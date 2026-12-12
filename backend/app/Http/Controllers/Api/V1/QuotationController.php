<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Quotations\AdminApproveQuotationRequest;
use App\Http\Requests\Quotations\CustomerRespondQuotationRequest;
use App\Http\Requests\Quotations\StoreQuotationRequest;
use App\Http\Resources\ServiceQuotationResource;
use App\Models\Payment;
use App\Models\QuotationItem;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class QuotationController extends Controller
{
    use ApiResponse;

    private const REQUESTER_VISIBLE_STATUSES = [
        'pending_customer',
        'approved',
        'rejected',
        'expired',
    ];

    public function index(Request $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        $query = ServiceQuotation::where('ticket_id', $ticket->id)
            ->with(['items', 'preparedBy', 'approvedBy'])
            ->latest('id');

        if ($request->user()->role === 'requester') {
            $query->whereIn('status', self::REQUESTER_VISIBLE_STATUSES);
        }

        return $this->successResponse(
            ServiceQuotationResource::collection($query->get()),
            'Quotations retrieved successfully.'
        );
    }

    public function store(StoreQuotationRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $data = $request->validated();
        $user = $request->user();

        $quotation = DB::transaction(function () use ($ticket, $user, $data): ServiceQuotation {
            $computedItems = [];
            $subtotal = 0.0;

            foreach ($data['items'] as $item) {
                $qty = round((float) $item['quantity'], 2);
                $unitPrice = round((float) $item['unit_price'], 2);
                $lineTotal = round($qty * $unitPrice, 2);
                $subtotal += $lineTotal;

                $computedItems[] = [
                    'item_type' => $item['item_type'] ?? 'service',
                    'description' => $item['description'],
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $totalAmount = round(max(0, $subtotal - $discount), 2);

            $quotation = ServiceQuotation::create([
                'ticket_id' => $ticket->id,
                'prepared_by' => $user->id,
                'approved_by' => null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'status' => 'pending_admin',
                'valid_until' => $data['valid_until'],
            ]);

            foreach ($computedItems as $itemData) {
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    ...$itemData,
                ]);
            }

            return $quotation;
        });

        $quotation->load(['items', 'preparedBy', 'approvedBy']);

        return $this->successResponse(
            new ServiceQuotationResource($quotation),
            'Quotation submitted for admin approval.',
            201
        );
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $status = $request->query('status', 'pending_admin');

        $query = ServiceQuotation::query()
            ->with(['ticket.requester', 'preparedBy', 'approvedBy', 'items'])
            ->latest('id');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $paginator = $query->paginate(10);

        return $this->successResponse([
            'items' => ServiceQuotationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ], 'Admin quotations queue retrieved successfully.');
    }

    public function adminApprove(
        AdminApproveQuotationRequest $request,
        NotificationService $notifications,
        int $id
    ): JsonResponse {
        $quotation = ServiceQuotation::findOrFail($id);

        if ($quotation->status !== 'pending_admin') {
            return $this->errorResponse('Only quotations pending admin approval can be reviewed.', 422);
        }

        $data = $request->validated();
        $admin = $request->user();

        DB::transaction(function () use ($quotation, $admin, $data): void {
            /** @var ServiceQuotation $locked */
            $locked = ServiceQuotation::lockForUpdate()->findOrFail($quotation->id);

            if (array_key_exists('discount', $data) && $data['discount'] !== null) {
                $discount = round((float) $data['discount'], 2);
                $locked->discount = $discount;
                $locked->total_amount = round(max(0, (float) $locked->subtotal - $discount), 2);
            }

            if ($data['action'] === 'approve') {
                $locked->status = 'pending_customer';
                $locked->approved_by = $admin->id;
            } else {
                $locked->status = 'rejected';
            }

            if (array_key_exists('note', $data) && $data['note'] !== null) {
                $locked->admin_notes = $data['note'];
            }

            $locked->save();
        });

        $updated = ServiceQuotation::with(['items', 'preparedBy', 'approvedBy', 'ticket.requester'])
            ->findOrFail($quotation->id);

        if ($data['action'] === 'approve') {
            $notifications->notifyQuotationApprovedByAdmin($updated);
        }

        return $this->successResponse(
            new ServiceQuotationResource($updated),
            $data['action'] === 'approve'
                ? 'Quotation approved and sent to customer.'
                : 'Quotation rejected and returned to agent.'
        );
    }

    public function customerRespond(CustomerRespondQuotationRequest $request, int $id): JsonResponse
    {
        $quotation = ServiceQuotation::with('ticket')->findOrFail($id);
        $user = $request->user();

        if ($user->role !== 'requester' || (int) $quotation->ticket->requester_id !== (int) $user->id) {
            return $this->errorResponse('Forbidden. Only the ticket requester can respond to this quotation.', 403);
        }

        if ($quotation->status !== 'pending_customer') {
            return $this->errorResponse('This quotation is not awaiting customer response.', 422);
        }

        $data = $request->validated();

        DB::transaction(function () use ($quotation, $data): void {
            /** @var ServiceQuotation $locked */
            $locked = ServiceQuotation::lockForUpdate()->findOrFail($quotation->id);

            if ($data['action'] === 'approve') {
                $locked->status = 'approved';
                if (array_key_exists('note', $data) && $data['note'] !== null) {
                    $locked->customer_notes = $data['note'];
                }
                $locked->save();

                $existingPayment = Payment::where('ticket_id', $locked->ticket_id)->first();
                if (! $existingPayment || $existingPayment->payment_status !== 'paid') {
                    Payment::updateOrCreate(
                        ['ticket_id' => $locked->ticket_id],
                        [
                            'quotation_id' => $locked->id,
                            'total_amount' => $locked->total_amount,
                            'payment_status' => 'unpaid',
                            'payment_method' => null,
                            'transaction_reference' => null,
                            'verified_by' => null,
                            'paid_at' => null,
                        ]
                    );
                }
            } else {
                $locked->status = 'rejected';
                if (array_key_exists('note', $data) && $data['note'] !== null) {
                    $locked->customer_notes = $data['note'];
                }
                $locked->save();
            }
        });

        $updated = ServiceQuotation::with(['items', 'preparedBy', 'approvedBy', 'ticket'])
            ->findOrFail($quotation->id);

        return $this->successResponse(
            new ServiceQuotationResource($updated),
            $data['action'] === 'approve'
                ? 'Quotation approved. Payment is now ready for submission.'
                : 'Quotation rejected.'
        );
    }
}
