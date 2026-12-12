<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Appointment
 */
class AppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'agent_id' => $this->agent_id,
            'requested_by' => $this->requested_by,
            'service_location_id' => $this->service_location_id,
            'appointment_date' => $this->appointment_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'status' => $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'agent' => $this->whenLoaded('agent', fn () => [
                'id' => $this->agent->id,
                'name' => $this->agent->name,
                'email' => $this->agent->email,
                'phone' => $this->agent->phone,
            ]),
            'requested_by_user' => $this->whenLoaded('requestedBy', fn () => [
                'id' => $this->requestedBy->id,
                'name' => $this->requestedBy->name,
                'role' => $this->requestedBy->role,
            ]),
            'service_location' => $this->whenLoaded('serviceLocation', fn () => new ServiceLocationResource($this->serviceLocation)),
            'ticket' => $this->whenLoaded('ticket', fn () => [
                'id' => $this->ticket->id,
                'ticket_number' => $this->ticket->ticket_number,
                'title' => $this->ticket->title,
                'status' => $this->ticket->status,
                'priority' => $this->ticket->priority,
                'contact_phone' => $this->ticket->contact_phone,
                'category' => $this->ticket->relationLoaded('category') && $this->ticket->category
                    ? ['id' => $this->ticket->category->id, 'name' => $this->ticket->category->name]
                    : null,
                'requester' => $this->ticket->relationLoaded('requester') && $this->ticket->requester
                    ? [
                        'id' => $this->ticket->requester->id,
                        'name' => $this->ticket->requester->name,
                        'phone' => $this->ticket->requester->phone,
                    ]
                    : null,
            ]),
        ];
    }
}
