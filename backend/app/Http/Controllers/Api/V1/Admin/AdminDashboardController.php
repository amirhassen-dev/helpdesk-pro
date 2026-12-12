<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\TicketResource;
use App\Models\Category;
use App\Models\Payment;
use App\Models\ServiceQuotation;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    use ApiResponse;

    private const CANONICAL_STATUSES = [
        'open',
        'assigned',
        'in_progress',
        'waiting_for_requester',
        'waiting_for_visit',
        'resolved',
        'closed',
        'reopened',
        'cancelled',
    ];

    public function index(): JsonResponse
    {
        $ticketAgg = Ticket::query()
            ->selectRaw("
                COUNT(*) as total_tickets,
                COALESCE(SUM(CASE WHEN ticket_scope = 'internal' THEN 1 ELSE 0 END), 0) as internal_count,
                COALESCE(SUM(CASE WHEN ticket_scope = 'external' THEN 1 ELSE 0 END), 0) as external_count,
                COALESCE(SUM(CASE WHEN agent_id IS NULL AND status NOT IN ('resolved', 'closed', 'cancelled') THEN 1 ELSE 0 END), 0) as unassigned_tickets_count
            ")
            ->first();

        $pendingQuotationsCount = (int) ServiceQuotation::where('status', 'pending_admin')->count();
        $pendingPaymentsCount = (int) Payment::where('payment_status', 'pending_verification')->count();
        $totalVerifiedRevenue = (float) Payment::where('payment_status', 'paid')->sum('total_amount');

        $statusCounts = Ticket::query()
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $ticketsByStatus = collect(self::CANONICAL_STATUSES)->map(fn (string $status) => [
            'status' => $status,
            'count' => (int) ($statusCounts[$status] ?? 0),
        ])->values();

        $ticketsByCategory = Category::query()
            ->leftJoin('tickets', function ($join): void {
                $join->on('tickets.category_id', '=', 'categories.id')
                    ->whereNull('tickets.deleted_at');
            })
            ->selectRaw('categories.id as category_id, categories.name as category_name, COUNT(tickets.id) as aggregate_count')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('aggregate_count')
            ->orderBy('categories.name')
            ->get()
            ->map(fn ($row) => [
                'category_id' => (int) $row->category_id,
                'category_name' => $row->category_name,
                'count' => (int) $row->aggregate_count,
            ])
            ->values();

        $recentUnassignedTickets = Ticket::query()
            ->whereNull('agent_id')
            ->whereNotIn('status', ['resolved', 'closed', 'cancelled'])
            ->with(['requester', 'category', 'latestPayment'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $recentPendingPayments = Payment::query()
            ->where('payment_status', 'pending_verification')
            ->with([
                'ticket.requester',
                'transactions' => fn ($query) => $query->latest('id'),
            ])
            ->latest('created_at')
            ->limit(5)
            ->get();

        return $this->successResponse([
            'kpis' => [
                'total_tickets' => (int) ($ticketAgg->total_tickets ?? 0),
                'internal_count' => (int) ($ticketAgg->internal_count ?? 0),
                'external_count' => (int) ($ticketAgg->external_count ?? 0),
                'unassigned_tickets_count' => (int) ($ticketAgg->unassigned_tickets_count ?? 0),
                'pending_quotations_count' => $pendingQuotationsCount,
                'pending_payments_count' => $pendingPaymentsCount,
                'total_verified_revenue' => round($totalVerifiedRevenue, 2),
            ],
            'tickets_by_status' => $ticketsByStatus,
            'tickets_by_category' => $ticketsByCategory,
            'recent_unassigned_tickets' => TicketResource::collection($recentUnassignedTickets),
            'recent_pending_payments' => PaymentResource::collection($recentPendingPayments),
        ], 'Admin dashboard loaded successfully.');
    }
}
