<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\StorePaymentRequest;
use App\Http\Requests\Payments\VerifyPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    use ApiResponse;

    public function index(int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        $payments = Payment::where('ticket_id', $ticket->id)
            ->with(['transactions' => fn ($q) => $q->latest('id'), 'quotation', 'verifiedBy'])
            ->latest('id')
            ->get();

        return $this->successResponse(
            PaymentResource::collection($payments),
            'Payments retrieved successfully.'
        );
    }

    public function store(StorePaymentRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);
        $user = $request->user();

        if ($user->role !== 'requester' || (int) $ticket->requester_id !== (int) $user->id) {
            return $this->errorResponse('Forbidden. Only the ticket requester can submit payment.', 403);
        }

        $approvedQuotation = ServiceQuotation::where('ticket_id', $ticket->id)
            ->where('status', 'approved')
            ->latest('id')
            ->first();

        $payment = Payment::where('ticket_id', $ticket->id)->latest('id')->first();

        if (! $approvedQuotation || ! $payment || ! in_array($payment->payment_status, ['unpaid', 'rejected'], true)) {
            return $this->errorResponse(
                'Payment can only be submitted for an approved quotation with unpaid or rejected status.',
                422
            );
        }

        $data = $request->validated();
        $proofPath = $request->hasFile('proof_file')
            ? $request->file('proof_file')->store('payment_proofs', 'local')
            : null;

        try {
            DB::transaction(function () use ($payment, $data, $proofPath): void {
                /** @var Payment $lockedPayment */
                $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);

                PaymentTransaction::create([
                    'payment_id' => $lockedPayment->id,
                    'amount' => $lockedPayment->total_amount,
                    'payment_method' => $data['payment_method'],
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'proof_file_path' => $proofPath,
                    'transaction_date' => now(),
                    'verification_status' => 'pending',
                ]);

                // Security rule: never mark as paid on customer submission
                $lockedPayment->update([
                    'payment_method' => $data['payment_method'],
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'payment_status' => 'pending_verification',
                    'verified_by' => null,
                    'paid_at' => null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath);
            }
            throw $e;
        }

        $updated = Payment::with(['transactions' => fn ($q) => $q->latest('id'), 'quotation', 'verifiedBy'])
            ->findOrFail($payment->id);

        return $this->successResponse(
            new PaymentResource($updated),
            'Payment proof submitted and awaiting admin verification.',
            201
        );
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $status = $request->query('payment_status', 'pending_verification');

        $query = Payment::query()
            ->with(['ticket.requester', 'quotation', 'transactions' => fn ($q) => $q->latest('id'), 'verifiedBy'])
            ->latest('id');

        if ($status && $status !== 'all') {
            $query->where('payment_status', $status);
        }

        $paginator = $query->paginate(10);

        return $this->successResponse([
            'items' => PaymentResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ], 'Admin payments queue retrieved successfully.');
    }

    public function proof(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $transaction = PaymentTransaction::with('payment.ticket')->findOrFail($id);
        $user = $request->user();

        $isAdmin = $user->role === 'admin';
        $isTicketRequester = $user->role === 'requester'
            && (int) $transaction->payment?->ticket?->requester_id === (int) $user->id;

        if (! $isAdmin && ! $isTicketRequester) {
            return $this->errorResponse('Forbidden. You are not authorized to access this payment proof.', 403);
        }

        if (! $transaction->proof_file_path || ! Storage::disk('local')->exists($transaction->proof_file_path)) {
            return $this->errorResponse('Payment proof file not found.', 404);
        }

        return Storage::disk('local')->response($transaction->proof_file_path);
    }

    public function verify(
        VerifyPaymentRequest $request,
        NotificationService $notifications,
        int $id
    ): JsonResponse {
        $payment = Payment::findOrFail($id);

        if ($payment->payment_status !== 'pending_verification') {
            return $this->errorResponse('Only payments pending verification can be reviewed.', 422);
        }

        $data = $request->validated();
        $admin = $request->user();

        DB::transaction(function () use ($payment, $admin, $data): void {
            /** @var Payment $locked */
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);
            $latestTx = $locked->transactions()->latest('id')->first();

            if ($data['action'] === 'verify') {
                $locked->payment_status = 'paid';
                $locked->verified_by = $admin->id;
                $locked->paid_at = now();
                $locked->save();

                if ($latestTx) {
                    $latestTx->update(['verification_status' => 'verified']);
                }
            } else {
                $locked->payment_status = 'rejected';
                $locked->verified_by = $admin->id;
                $locked->paid_at = null;
                $locked->save();

                if ($latestTx) {
                    $latestTx->update([
                        'verification_status' => 'rejected',
                        'notes' => $data['rejection_reason'],
                    ]);
                }
            }
        });

        $updated = Payment::with(['transactions' => fn ($q) => $q->latest('id'), 'quotation', 'verifiedBy', 'ticket.requester'])
            ->findOrFail($payment->id);

        if ($data['action'] === 'verify') {
            $notifications->notifyPaymentVerified($updated);
        }

        return $this->successResponse(
            new PaymentResource($updated),
            $data['action'] === 'verify'
                ? 'Payment verified and marked as paid.'
                : 'Payment proof rejected.'
        );
    }
}
