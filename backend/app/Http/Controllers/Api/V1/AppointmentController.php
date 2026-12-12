<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointments\StoreAppointmentRequest;
use App\Http\Requests\Appointments\UpdateAppointmentRequest;
use App\Http\Requests\Appointments\UpdateAppointmentStatusRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Ticket;
use App\Models\TicketHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
    use ApiResponse;

    public function index(int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('view', $ticket);

        $appointments = Appointment::where('ticket_id', $ticket->id)
            ->with(['agent', 'serviceLocation', 'requestedBy'])
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();

        return $this->successResponse(
            AppointmentResource::collection($appointments),
            'Appointments retrieved successfully.'
        );
    }

    public function store(StoreAppointmentRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::findOrFail($id);

        Gate::authorize('manageTechnicalWork', $ticket);

        if ($ticket->support_method !== 'physical') {
            return $this->errorResponse(
                'Appointments can only be scheduled after diagnosis selects Physical support.',
                422
            );
        }

        $data = $request->validated();
        $user = $request->user();

        $appointment = DB::transaction(function () use ($id, $user, $data): Appointment {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::lockForUpdate()->findOrFail($id);

            $appointment = Appointment::create([
                'ticket_id' => $lockedTicket->id,
                'agent_id' => $lockedTicket->agent_id ?? $user->id,
                'requested_by' => $user->id,
                'service_location_id' => (int) $data['service_location_id'],
                'appointment_date' => $data['appointment_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'] ?? null,
                'status' => 'requested',
                'notes' => $data['notes'] ?? null,
            ]);

            $oldStatus = $lockedTicket->status;
            if ($oldStatus !== 'waiting_for_visit') {
                $lockedTicket->status = 'waiting_for_visit';
                $lockedTicket->save();

                TicketHistory::create([
                    'ticket_id' => $lockedTicket->id,
                    'changed_by' => $user->id,
                    'old_status' => $oldStatus,
                    'new_status' => 'waiting_for_visit',
                    'note' => 'Physical visit appointment scheduled.',
                ]);
            }

            return $appointment;
        });

        $appointment->load(['agent', 'serviceLocation', 'requestedBy', 'ticket']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment scheduled successfully.',
            201
        );
    }

    public function update(UpdateAppointmentRequest $request, int $id): JsonResponse
    {
        $appointment = Appointment::with('ticket')->findOrFail($id);

        Gate::authorize('manageTechnicalWork', $appointment->ticket);

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return $this->errorResponse(
                'Cannot update a completed or cancelled appointment.',
                422
            );
        }

        $data = $request->validated();

        $appointment->update([
            'service_location_id' => (int) $data['service_location_id'],
            'appointment_date' => $data['appointment_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'] ?? null,
            'notes' => $data['notes'] ?? $appointment->notes,
            'status' => 'rescheduled',
        ]);

        $appointment->load(['agent', 'serviceLocation', 'requestedBy', 'ticket']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment updated successfully.'
        );
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, int $id): JsonResponse
    {
        $appointment = Appointment::with('ticket')->findOrFail($id);
        $ticket = $appointment->ticket;
        $user = $request->user();

        $isAdmin = $user->role === 'admin';
        $isAssignedAgent = $user->role === 'agent' && (int) $ticket->agent_id === (int) $user->id;
        $isTicketRequester = $user->role === 'requester' && (int) $ticket->requester_id === (int) $user->id;

        if (! $isAdmin && ! $isAssignedAgent && ! $isTicketRequester) {
            return $this->errorResponse(
                'Forbidden. You are not authorized to update this appointment.',
                403
            );
        }

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return $this->errorResponse(
                'Cannot change status of a completed or cancelled appointment.',
                422
            );
        }

        $nextStatus = $request->validated('status');

        if ($isTicketRequester && ! in_array($nextStatus, ['confirmed', 'rescheduled', 'cancelled'], true)) {
            return $this->errorResponse(
                'Forbidden. Requesters can only confirm, request reschedule, or cancel appointments.',
                403
            );
        }

        if (($isAssignedAgent || $isAdmin) && ! in_array($nextStatus, ['rescheduled', 'completed', 'cancelled'], true)) {
            return $this->errorResponse(
                'Forbidden. Agents and Admins can only mark appointments rescheduled, completed, or cancelled.',
                403
            );
        }

        $appointment->status = $nextStatus;
        if ($request->filled('notes')) {
            $appointment->notes = $request->validated('notes');
        }
        $appointment->save();

        $appointment->load(['agent', 'serviceLocation', 'requestedBy', 'ticket']);

        return $this->successResponse(
            new AppointmentResource($appointment),
            'Appointment status updated successfully.'
        );
    }

    public function todayForAgent(Request $request): JsonResponse
    {
        $appointments = Appointment::where('agent_id', $request->user()->id)
            ->whereDate('appointment_date', today())
            ->whereIn('status', ['requested', 'confirmed', 'rescheduled'])
            ->with(['ticket.requester', 'ticket.category', 'serviceLocation'])
            ->orderBy('start_time')
            ->get();

        return $this->successResponse(
            AppointmentResource::collection($appointments),
            "Today's appointments retrieved successfully."
        );
    }
}
