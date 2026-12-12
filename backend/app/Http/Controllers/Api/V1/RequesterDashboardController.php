<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RequesterDashboardController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $requesterId = $request->user()->id;

        $kpiRow = Ticket::query()
            ->where('requester_id', $requesterId)
            ->selectRaw("
                COUNT(*) as my_total_tickets,
                COALESCE(SUM(CASE WHEN status IN ('open', 'assigned', 'in_progress', 'waiting_for_requester', 'waiting_for_visit', 'reopened') THEN 1 ELSE 0 END), 0) as open_or_in_progress,
                COALESCE(SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END), 0) as resolved_or_closed
            ")
            ->first();

        $actionRequiredQuery = Ticket::query()
            ->where('requester_id', $requesterId)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->where(function ($query): void {
                $query->whereHas('quotations', fn ($q) => $q->where('status', 'pending_customer'))
                    ->orWhereHas('latestPayment', fn ($p) => $p->whereIn('payment_status', ['unpaid', 'rejected']));
            });

        $pendingActionCount = (int) (clone $actionRequiredQuery)->count();

        $actionRequiredTickets = (clone $actionRequiredQuery)
            ->with(['category', 'agent.agentProfile', 'latestPayment'])
            ->withCount([
                'quotations as pending_customer_quotations_count' => fn ($q) => $q->where('status', 'pending_customer'),
            ])
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $recentTickets = Ticket::query()
            ->where('requester_id', $requesterId)
            ->with(['category', 'agent.agentProfile', 'latestPayment'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return $this->successResponse([
            'kpis' => [
                'my_total_tickets' => (int) ($kpiRow->my_total_tickets ?? 0),
                'open_or_in_progress' => (int) ($kpiRow->open_or_in_progress ?? 0),
                'pending_action_count' => $pendingActionCount,
                'resolved_or_closed' => (int) ($kpiRow->resolved_or_closed ?? 0),
            ],
            'action_required_tickets' => TicketResource::collection($actionRequiredTickets),
            'recent_tickets' => TicketResource::collection($recentTickets),
        ], 'Requester dashboard loaded successfully.');
    }
}
