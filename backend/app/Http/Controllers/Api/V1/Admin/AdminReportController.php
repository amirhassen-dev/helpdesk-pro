<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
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

    private const PAYMENT_METHODS = ['telebirr', 'bank_transfer', 'cash', 'online'];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        [$from, $to] = $this->resolveDateRange($validated);

        return $this->successResponse([
            'period' => [
                'from_date' => $from->toDateString(),
                'to_date' => $to->toDateString(),
            ],
            'ticket_volume' => $this->buildTicketVolume($from, $to),
            'agent_performance' => $this->buildAgentPerformance($from, $to),
            'financial_summary' => $this->buildFinancialSummary($from, $to),
        ], 'Reports generated successfully.');
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['tickets', 'agents', 'revenue'])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        [$from, $to] = $this->resolveDateRange($validated);
        $type = $validated['type'];
        $filename = sprintf('helpdesk-%s-report-%s-to-%s.csv', $type, $from->toDateString(), $to->toDateString());

        return response()->streamDownload(function () use ($type, $from, $to): void {
            $handle = fopen('php://output', 'w');

            if ($type === 'tickets') {
                fputcsv($handle, [
                    'Ticket Number',
                    'Title',
                    'Scope',
                    'Category',
                    'Priority',
                    'Status',
                    'Support Method',
                    'Payment Status',
                    'Requester',
                    'Assigned Agent',
                    'Created At',
                    'Resolved At',
                ]);

                Ticket::query()
                    ->whereBetween('created_at', [$from, $to])
                    ->with(['requester', 'agent', 'category', 'latestPayment'])
                    ->orderBy('id')
                    ->chunkById(200, function ($tickets) use ($handle): void {
                        foreach ($tickets as $ticket) {
                            fputcsv($handle, [
                                $ticket->ticket_number,
                                $ticket->title,
                                $ticket->ticket_scope,
                                $ticket->category?->name ?? 'N/A',
                                $ticket->priority,
                                $ticket->status,
                                $ticket->support_method ?? 'pending',
                                $ticket->resolvedPaymentStatus(),
                                $ticket->requester?->name ?? 'N/A',
                                $ticket->agent?->name ?? 'Unassigned',
                                $ticket->created_at?->toDateTimeString() ?? '',
                                $ticket->resolved_at?->toDateTimeString() ?? '',
                            ]);
                        }
                    });
            } elseif ($type === 'agents') {
                fputcsv($handle, [
                    'Agent ID',
                    'Agent Name',
                    'Specialization',
                    'Assigned Tickets',
                    'Resolved Tickets',
                    'Avg Resolution Hours',
                    'Total Work Log Minutes',
                ]);

                foreach ($this->buildAgentPerformance($from, $to) as $row) {
                    fputcsv($handle, [
                        $row['agent_id'],
                        $row['name'],
                        $row['specialization_title'],
                        $row['assigned_count'],
                        $row['resolved_count'],
                        number_format((float) $row['avg_resolution_hours'], 2, '.', ''),
                        $row['total_work_log_minutes'],
                    ]);
                }
            } else {
                $summary = $this->buildFinancialSummary($from, $to);

                fputcsv($handle, [
                    'Payment Method / Metric',
                    'Transactions Count',
                    'Amount (ETB)',
                    'From Date',
                    'To Date',
                ]);

                foreach ($summary['revenue_by_method'] as $methodRow) {
                    fputcsv($handle, [
                        strtoupper((string) $methodRow['payment_method']),
                        $methodRow['transactions_count'],
                        number_format((float) $methodRow['total_amount'], 2, '.', ''),
                        $from->toDateString(),
                        $to->toDateString(),
                    ]);
                }

                fputcsv($handle, [
                    'TOTAL VERIFIED REVENUE (PAID)',
                    '',
                    number_format((float) $summary['total_verified_revenue'], 2, '.', ''),
                    $from->toDateString(),
                    $to->toDateString(),
                ]);
                fputcsv($handle, [
                    'PENDING VERIFICATION AMOUNT',
                    '',
                    number_format((float) $summary['pending_verification_amount'], 2, '.', ''),
                    $from->toDateString(),
                    $to->toDateString(),
                ]);
                fputcsv($handle, [
                    'UNPAID APPROVED QUOTATIONS',
                    '',
                    number_format((float) $summary['unpaid_approved_quotations_amount'], 2, '.', ''),
                    $from->toDateString(),
                    $to->toDateString(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(array $validated): array
    {
        $from = ! empty($validated['from_date'])
            ? Carbon::parse($validated['from_date'])->startOfDay()
            : now()->subDays(29)->startOfDay();

        $to = ! empty($validated['to_date'])
            ? Carbon::parse($validated['to_date'])->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTicketVolume(Carbon $from, Carbon $to): array
    {
        $agg = Ticket::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("
                COUNT(*) as total_tickets,
                COALESCE(SUM(CASE WHEN ticket_scope = 'internal' THEN 1 ELSE 0 END), 0) as internal_count,
                COALESCE(SUM(CASE WHEN ticket_scope = 'external' THEN 1 ELSE 0 END), 0) as external_count,
                COALESCE(SUM(CASE WHEN support_method = 'remote' THEN 1 ELSE 0 END), 0) as remote_count,
                COALESCE(SUM(CASE WHEN support_method = 'physical' THEN 1 ELSE 0 END), 0) as physical_count,
                COALESCE(SUM(CASE WHEN support_method IS NULL THEN 1 ELSE 0 END), 0) as pending_diagnosis_count
            ")
            ->first();

        $statusCounts = Ticket::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $byStatus = collect(self::CANONICAL_STATUSES)->map(fn (string $status) => [
            'status' => $status,
            'count' => (int) ($statusCounts[$status] ?? 0),
        ])->values()->all();

        $byCategory = Category::query()
            ->leftJoin('tickets', function ($join) use ($from, $to): void {
                $join->on('tickets.category_id', '=', 'categories.id')
                    ->whereNull('tickets.deleted_at')
                    ->whereBetween('tickets.created_at', [$from, $to]);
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
            ->values()
            ->all();

        return [
            'total_tickets' => (int) ($agg->total_tickets ?? 0),
            'internal_count' => (int) ($agg->internal_count ?? 0),
            'external_count' => (int) ($agg->external_count ?? 0),
            'remote_count' => (int) ($agg->remote_count ?? 0),
            'physical_count' => (int) ($agg->physical_count ?? 0),
            'pending_diagnosis_count' => (int) ($agg->pending_diagnosis_count ?? 0),
            'by_status' => $byStatus,
            'by_category' => $byCategory,
            'by_support_method' => [
                ['support_method' => 'remote', 'count' => (int) ($agg->remote_count ?? 0)],
                ['support_method' => 'physical', 'count' => (int) ($agg->physical_count ?? 0)],
                ['support_method' => 'pending_diagnosis', 'count' => (int) ($agg->pending_diagnosis_count ?? 0)],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildAgentPerformance(Carbon $from, Carbon $to): array
    {
        $agents = User::query()
            ->where('role', 'agent')
            ->where('is_active', true)
            ->with('agentProfile')
            ->orderBy('name')
            ->get();

        $assignedCounts = Ticket::query()
            ->whereNotNull('agent_id')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('agent_id, COUNT(*) as aggregate_count')
            ->groupBy('agent_id')
            ->pluck('aggregate_count', 'agent_id');

        $resolvedCounts = Ticket::query()
            ->whereNotNull('agent_id')
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$from, $to])
            ->selectRaw('agent_id, COUNT(*) as aggregate_count')
            ->groupBy('agent_id')
            ->pluck('aggregate_count', 'agent_id');

        $driver = DB::connection()->getDriverName();
        $avgExpr = $driver === 'sqlite'
            ? 'AVG((julianday(resolved_at) - julianday(created_at)) * 24.0)'
            : 'AVG(TIMESTAMPDIFF(SECOND, created_at, resolved_at) / 3600.0)';

        $avgResolutionHours = Ticket::query()
            ->whereNotNull('agent_id')
            ->whereNotNull('resolved_at')
            ->whereBetween('resolved_at', [$from, $to])
            ->selectRaw("agent_id, {$avgExpr} as avg_hours")
            ->groupBy('agent_id')
            ->pluck('avg_hours', 'agent_id');

        $workLogMinutes = WorkLog::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('user_id, SUM(time_spent_minutes) as total_minutes')
            ->groupBy('user_id')
            ->pluck('total_minutes', 'user_id');

        return $agents->map(function (User $agent) use (
            $assignedCounts,
            $resolvedCounts,
            $avgResolutionHours,
            $workLogMinutes
        ): array {
            $resolvedCount = (int) ($resolvedCounts[$agent->id] ?? 0);
            $rawAvg = (float) ($avgResolutionHours[$agent->id] ?? 0);

            return [
                'agent_id' => $agent->id,
                'name' => $agent->name,
                'email' => $agent->email,
                'specialization_title' => $agent->agentProfile?->specialization_title ?? 'Support Agent',
                'assigned_count' => (int) ($assignedCounts[$agent->id] ?? 0),
                'resolved_count' => $resolvedCount,
                'avg_resolution_hours' => $resolvedCount > 0 ? round(max(0.0, $rawAvg), 2) : 0.0,
                'total_work_log_minutes' => (int) ($workLogMinutes[$agent->id] ?? 0),
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFinancialSummary(Carbon $from, Carbon $to): array
    {
        $paidTimestampExpr = DB::raw('COALESCE(paid_at, updated_at)');

        $totalVerifiedRevenue = (float) Payment::query()
            ->where('payment_status', 'paid')
            ->whereBetween($paidTimestampExpr, [$from, $to])
            ->sum('total_amount');

        $pendingVerificationAmount = (float) Payment::query()
            ->where('payment_status', 'pending_verification')
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_amount');

        $unpaidApprovedQuotationsAmount = (float) Payment::query()
            ->whereIn('payment_status', ['unpaid', 'rejected'])
            ->whereHas('quotation', fn ($q) => $q->where('status', 'approved'))
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_amount');

        $groupedMethods = Payment::query()
            ->where('payment_status', 'paid')
            ->whereBetween($paidTimestampExpr, [$from, $to])
            ->selectRaw('payment_method, COUNT(*) as transactions_count, COALESCE(SUM(total_amount), 0) as total_amount')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $revenueByMethod = collect(self::PAYMENT_METHODS)->map(function (string $method) use ($groupedMethods): array {
            $row = $groupedMethods->get($method);

            return [
                'payment_method' => $method,
                'transactions_count' => (int) ($row->transactions_count ?? 0),
                'total_amount' => round((float) ($row->total_amount ?? 0), 2),
            ];
        })->values()->all();

        return [
            'total_verified_revenue' => round($totalVerifiedRevenue, 2),
            'pending_verification_amount' => round($pendingVerificationAmount, 2),
            'unpaid_approved_quotations_amount' => round($unpaidApprovedQuotationsAmount, 2),
            'revenue_by_method' => $revenueByMethod,
        ];
    }
}
