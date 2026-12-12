<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\AssignTicketRequest;
use App\Http\Requests\Tickets\ReopenTicketRequest;
use App\Http\Requests\Tickets\ResolveTicketRequest;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateDiagnosisRequest;
use App\Http\Requests\Tickets\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PaymentGateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Ticket::class);

        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $user = $request->user();

        $query = Ticket::query()
            ->with([
                'requester.department',
                'agent.agentProfile',
                'category',
                'customerOrganization',
                'latestPayment',
            ]);

        if ($user->role === 'requester') {
            $query->where('requester_id', $user->id);
        } elseif ($user->role === 'agent') {
            $query->where('agent_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($scope = $request->query('ticket_scope')) {
            $query->where('ticket_scope', $scope);
        }

        if (filter_var($request->query('unassigned'), FILTER_VALIDATE_BOOLEAN)) {
            $query->whereNull('agent_id');
        } elseif ($agentId = $request->query('agent_id')) {
            $query->where('agent_id', (int) $agentId);
        }

        if ($orgId = $request->query('customer_organization_id')) {
            $query->where('customer_organization_id', (int) $orgId);
        }

        if ($departmentId = $request->query('department_id')) {
            $query->whereHas('requester', fn ($sub) => $sub->where('department_id', (int) $departmentId));
        }

        if ($paymentStatus = $request->query('payment_status')) {
            if ($paymentStatus === 'not_required') {
                $query->where('ticket_scope', 'internal');
            } elseif ($paymentStatus === 'unpaid') {
                $query->where('ticket_scope', 'external')
                    ->where(function ($sub): void {
                        $sub->whereHas('latestPayment', fn ($p) => $p->where('payment_status', 'unpaid'))
                            ->orWhereDoesntHave('payments');
                    });
            } elseif (in_array($paymentStatus, ['pending_verification', 'paid', 'rejected'], true)) {
                $query->where('ticket_scope', 'external')
                    ->whereHas('latestPayment', fn ($p) => $p->where('payment_status', $paymentStatus));
            }
        }

        if (! empty($validated['from_date'])) {
            $query->where('created_at', '>=', Carbon::parse($validated['from_date'])->startOfDay());
        }

        if (! empty($validated['to_date'])) {
            $query->where('created_at', '<=', Carbon::parse($validated['to_date'])->endOfDay());
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('contact_phone', 'like', "%{$search}%");
            });
        }

        if ($user->role === 'agent' || $request->query('sort') === 'priority') {
            $query->orderByRaw(
                "CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END ASC"
            )->orderByDesc('created_at');
        } else {
            $query->orderByDesc('created_at');
        }

        $perPage = min(max((int) ($validated['per_page'] ?? 10), 1), 50);
        $paginator = $query->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            TicketResource::collection($paginator->items()),
            'Tickets retrieved successfully.'
        );
    }

    public function store(StoreTicketRequest $request, NotificationService $notifications): JsonResponse
    {
        Gate::authorize('create', Ticket::class);

        $user = $request->user();
        $data = $request->validated();

        $ticket = DB::transaction(function () use ($user, $data): Ticket {
            $ticketNumber = $this->generateNextTicketNumber();

            $ticket = Ticket::create([
                'ticket_number' => $ticketNumber,
                'requester_id' => $user->id,
                'agent_id' => null,
                'category_id' => (int) $data['category_id'],
                'customer_organization_id' => $user->customer_organization_id,
                'service_location_id' => $data['service_location_id'] ?? null,
                'ticket_scope' => $user->user_type,
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'open',
                'preferred_support_method' => $data['preferred_support_method'] ?? 'no_preference',
                'contact_phone' => $data['contact_phone'],
            ]);

            TicketHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $user->id,
                'old_status' => null,
                'new_status' => 'open',
                'note' => 'Ticket submitted.',
            ]);

            return $ticket;
        });

        $ticket->load($this->detailRelations());
        $notifications->notifyNewTicket($ticket);

        return $this->successResponse(
            new TicketResource($ticket),
            'Ticket created successfully.',
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        $ticket = Ticket::with($this->detailRelations())->findOrFail($id);

        Gate::authorize('view', $ticket);

        return $this->successResponse(
            new TicketResource($ticket),
            'Ticket retrieved successfully.'
        );
    }

    public function update(UpdateTicketRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('update', $ticket);

        $ticket->update($request->validated());

        $ticket->load($this->detailRelations());

        return $this->successResponse(
            new TicketResource($ticket),
            'Ticket updated successfully.'
        );
    }

    public function updateDiagnosis(UpdateDiagnosisRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        $data = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($id, $user, $data): void {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::lockForUpdate()->findOrFail($id);
            $lockedTicket->support_method = $data['support_method'];
            $lockedTicket->support_method_reason = $data['support_method_reason'];

            if ($lockedTicket->status === 'assigned') {
                $lockedTicket->status = 'in_progress';
                TicketHistory::create([
                    'ticket_id' => $lockedTicket->id,
                    'changed_by' => $user->id,
                    'old_status' => 'assigned',
                    'new_status' => 'in_progress',
                    'note' => 'Diagnosis completed: '.$data['support_method'],
                ]);
            }

            $lockedTicket->save();
        });

        $updated = Ticket::with($this->detailRelations())->findOrFail($id);

        return $this->successResponse(
            new TicketResource($updated),
            'Diagnosis and support method saved successfully.'
        );
    }

    public function assign(AssignTicketRequest $request, NotificationService $notifications, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('assign', $ticket);

        $data = $request->validated();
        $admin = $request->user();
        $agent = User::where('role', 'agent')->where('is_active', true)->findOrFail((int) $data['agent_id']);

        DB::transaction(function () use ($id, $admin, $agent, $data): void {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::lockForUpdate()->findOrFail($id);
            $oldStatus = $lockedTicket->status;

            if ($lockedTicket->agent_id !== null) {
                TicketAssignment::where('ticket_id', $lockedTicket->id)
                    ->whereNull('unassigned_at')
                    ->update(['unassigned_at' => now()]);
            }

            TicketAssignment::create([
                'ticket_id' => $lockedTicket->id,
                'agent_id' => $agent->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
                'note' => $data['note'] ?? null,
            ]);

            $lockedTicket->agent_id = $agent->id;
            if ($lockedTicket->status === 'open') {
                $lockedTicket->status = 'assigned';
            }
            $lockedTicket->save();

            TicketHistory::create([
                'ticket_id' => $lockedTicket->id,
                'changed_by' => $admin->id,
                'old_status' => $oldStatus,
                'new_status' => $lockedTicket->status,
                'note' => $data['note'] ?? "Assigned to {$agent->name}.",
            ]);
        });

        $updated = Ticket::with($this->detailRelations())->findOrFail($id);
        $notifications->notifyAgentAssigned($updated, $agent);

        return $this->successResponse(
            new TicketResource($updated),
            'Ticket assigned successfully.'
        );
    }

    public function resolve(
        ResolveTicketRequest $request,
        PaymentGateService $paymentGate,
        NotificationService $notifications,
        int $id
    ): JsonResponse {
        $ticket = Ticket::with('latestPayment')->findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);
        $paymentGate->ensureUnlocked($ticket, 'Payment must be verified by Admin before resolving this ticket.');

        $data = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($id, $user, $data): void {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::lockForUpdate()->findOrFail($id);
            $oldStatus = $lockedTicket->status;

            $lockedTicket->root_cause = $data['root_cause'];
            $lockedTicket->resolution_notes = $data['resolution_notes'];
            $lockedTicket->resolved_at = now();
            $lockedTicket->status = 'resolved';
            $lockedTicket->save();

            TicketHistory::create([
                'ticket_id' => $lockedTicket->id,
                'changed_by' => $user->id,
                'old_status' => $oldStatus,
                'new_status' => 'resolved',
                'note' => 'Ticket marked as resolved.',
            ]);
        });

        $updated = Ticket::with($this->detailRelations())->findOrFail($id);
        $notifications->notifyTicketResolved($updated);

        return $this->successResponse(
            new TicketResource($updated),
            'Ticket resolved successfully.'
        );
    }

    public function close(
        Request $request,
        PaymentGateService $paymentGate,
        NotificationService $notifications,
        int $id
    ): JsonResponse {
        $ticket = Ticket::with('latestPayment')->findOrFail($id);
        $user = $request->user();

        Gate::authorize('view', $ticket);

        if (! in_array($user->role, ['requester', 'admin'], true)) {
            return $this->errorResponse('Forbidden. Only the requester or an admin can close a ticket.', 403);
        }

        $paymentGate->ensureUnlocked($ticket);

        if ($ticket->status !== 'resolved') {
            return $this->errorResponse('Only resolved tickets can be closed.', 422);
        }

        DB::transaction(function () use ($id, $user): void {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::lockForUpdate()->findOrFail($id);
            $oldStatus = $lockedTicket->status;

            $lockedTicket->closed_at = now();
            $lockedTicket->status = 'closed';
            $lockedTicket->save();

            TicketHistory::create([
                'ticket_id' => $lockedTicket->id,
                'changed_by' => $user->id,
                'old_status' => $oldStatus,
                'new_status' => 'closed',
                'note' => 'Fix confirmed and ticket closed.',
            ]);
        });

        $updated = Ticket::with($this->detailRelations())->findOrFail($id);
        $notifications->notifyTicketClosed($updated);

        return $this->successResponse(
            new TicketResource($updated),
            'Ticket closed successfully.'
        );
    }

    public function reopen(
        ReopenTicketRequest $request,
        NotificationService $notifications,
        int $id
    ): JsonResponse {
        $ticket = Ticket::findOrFail($id);
        $user = $request->user();

        Gate::authorize('view', $ticket);

        if ($user->role === 'requester') {
            if ($ticket->status === 'closed') {
                return $this->errorResponse(
                    'Forbidden. Closed tickets can only be reopened by an agent or admin.',
                    403
                );
            }

            if ($ticket->status !== 'resolved') {
                return $this->errorResponse('Only resolved tickets can be reopened.', 422);
            }
        } elseif (! in_array($ticket->status, ['resolved', 'closed'], true)) {
            return $this->errorResponse('Only resolved or closed tickets can be reopened.', 422);
        }

        $note = $request->validated('note');

        DB::transaction(function () use ($id, $user, $note): void {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::lockForUpdate()->findOrFail($id);
            $oldStatus = $lockedTicket->status;

            $lockedTicket->status = 'reopened';
            $lockedTicket->resolved_at = null;
            $lockedTicket->closed_at = null;
            $lockedTicket->save();

            TicketHistory::create([
                'ticket_id' => $lockedTicket->id,
                'changed_by' => $user->id,
                'old_status' => $oldStatus,
                'new_status' => 'reopened',
                'note' => $note,
            ]);
        });

        $updated = Ticket::with($this->detailRelations())->findOrFail($id);
        $notifications->notifyTicketReopened($updated, $user, $note);

        return $this->successResponse(
            new TicketResource($updated),
            'Ticket reopened successfully.'
        );
    }

    /**
     * @return array<int|string, mixed>
     */
    private function detailRelations(): array
    {
        return [
            'requester.department',
            'agent.agentProfile',
            'category',
            'customerOrganization',
            'serviceLocation',
            'latestPayment',
            'histories' => fn ($query) => $query->with('changedBy')->latest('created_at'),
            'assignments' => fn ($query) => $query->with(['agent', 'assignedBy'])->latest('assigned_at'),
        ];
    }

    private function generateNextTicketNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "TKT-{$year}-";

        $existingNumbers = Ticket::withTrashed()
            ->where('ticket_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('ticket_number');

        $maxSequence = 0;
        foreach ($existingNumbers as $number) {
            if (preg_match('/^TKT-\d{4}-(\d+)$/', (string) $number, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSequence) {
                    $maxSequence = $seq;
                }
            }
        }

        return sprintf('%s%05d', $prefix, $maxSequence + 1);
    }
}
