<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\TicketResource;
use App\Models\Appointment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentDashboardController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $agentId = $request->user()->id;
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();

        $kpiRow = Ticket::query()
            ->where('agent_id', $agentId)
            ->selectRaw(
                "
                COALESCE(SUM(CASE WHEN status NOT IN ('resolved', 'closed', 'cancelled') THEN 1 ELSE 0 END), 0) as assigned_to_me,
                COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) as in_progress,
                COALESCE(SUM(CASE WHEN status = 'waiting_for_visit' THEN 1 ELSE 0 END), 0) as waiting_for_visit,
                COALESCE(SUM(CASE WHEN resolved_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) as resolved_this_month
                ",
                [$monthStart, $monthEnd]
            )
            ->first();

        $todaysAppointments = Appointment::query()
            ->where('agent_id', $agentId)
            ->whereDate('appointment_date', now()->toDateString())
            ->whereIn('status', ['requested', 'confirmed', 'rescheduled'])
            ->with(['ticket.requester', 'serviceLocation'])
            ->orderBy('start_time')
            ->get();

        $priorityQueue = Ticket::query()
            ->where('agent_id', $agentId)
            ->whereNotIn('status', ['resolved', 'closed', 'cancelled'])
            ->with(['requester', 'category', 'latestPayment'])
            ->orderByRaw(
                "CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 WHEN 'low' THEN 4 ELSE 5 END ASC"
            )
            ->orderBy('created_at')
            ->limit(10)
            ->get();

        return $this->successResponse([
            'kpis' => [
                'assigned_to_me' => (int) ($kpiRow->assigned_to_me ?? 0),
                'in_progress' => (int) ($kpiRow->in_progress ?? 0),
                'waiting_for_visit' => (int) ($kpiRow->waiting_for_visit ?? 0),
                'resolved_this_month' => (int) ($kpiRow->resolved_this_month ?? 0),
            ],
            'todays_appointments' => AppointmentResource::collection($todaysAppointments),
            'priority_queue' => TicketResource::collection($priorityQueue),
        ], 'Agent dashboard loaded successfully.');
    }
}
