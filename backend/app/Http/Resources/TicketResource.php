<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_number' => $this->ticket_number,
            'requester_id' => $this->requester_id,
            'agent_id' => $this->agent_id,
            'category_id' => $this->category_id,
            'customer_organization_id' => $this->customer_organization_id,
            'service_location_id' => $this->service_location_id,
            'ticket_scope' => $this->ticket_scope,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'status' => $this->status,
            'preferred_support_method' => $this->preferred_support_method,
            'support_method' => $this->support_method,
            'support_method_reason' => $this->support_method_reason,
            'contact_phone' => $this->contact_phone,
            'root_cause' => $this->root_cause,
            'resolution_notes' => $this->resolution_notes,
            'is_payment_unlocked' => $this->isPaymentUnlocked(),
            'payment_status' => $this->resolvedPaymentStatus(),
            'pending_customer_quotations_count' => $this->when(
                isset($this->pending_customer_quotations_count),
                fn () => (int) $this->pending_customer_quotations_count
            ),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'requester' => $this->whenLoaded('requester', fn () => [
                'id' => $this->requester->id,
                'name' => $this->requester->name,
                'email' => $this->requester->email,
                'phone' => $this->requester->phone,
                'user_type' => $this->requester->user_type,
                'department' => $this->requester->relationLoaded('department') && $this->requester->department
                    ? [
                        'id' => $this->requester->department->id,
                        'name' => $this->requester->department->name,
                    ]
                    : null,
            ]),
            'agent' => $this->whenLoaded('agent', function () {
                if (! $this->agent) {
                    return null;
                }

                return [
                    'id' => $this->agent->id,
                    'name' => $this->agent->name,
                    'email' => $this->agent->email,
                    'phone' => $this->agent->phone,
                    'agent_profile' => $this->agent->relationLoaded('agentProfile') && $this->agent->agentProfile
                        ? [
                            'specialization_title' => $this->agent->agentProfile->specialization_title,
                            'skill_level' => $this->agent->agentProfile->skill_level,
                            'max_active_tickets' => (int) $this->agent->agentProfile->max_active_tickets,
                            'is_available' => (bool) $this->agent->agentProfile->is_available,
                        ]
                        : null,
                ];
            }),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'customer_organization' => $this->whenLoaded('customerOrganization', function () {
                if (! $this->customerOrganization) {
                    return null;
                }

                return [
                    'id' => $this->customerOrganization->id,
                    'organization_name' => $this->customerOrganization->organization_name,
                ];
            }),
            'service_location' => $this->whenLoaded('serviceLocation', function () {
                if (! $this->serviceLocation) {
                    return null;
                }

                return new ServiceLocationResource($this->serviceLocation);
            }),
            'histories' => TicketHistoryResource::collection($this->whenLoaded('histories')),
            'assignments' => TicketAssignmentResource::collection($this->whenLoaded('assignments')),
        ];
    }
}
