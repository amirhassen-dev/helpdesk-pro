<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'user_type' => $this->user_type,
            'is_active' => (bool) $this->is_active,
            'department_id' => $this->department_id,
            'customer_organization_id' => $this->customer_organization_id,
            'department' => $this->whenLoaded('department', fn () => [
                'id' => $this->department->id,
                'name' => $this->department->name,
            ]),
            'customer_organization' => $this->whenLoaded('customerOrganization', fn () => [
                'id' => $this->customerOrganization->id,
                'organization_name' => $this->customerOrganization->organization_name,
                'contact_email' => $this->customerOrganization->contact_email,
                'contact_phone' => $this->customerOrganization->contact_phone,
                'address' => $this->customerOrganization->address,
                'is_active' => (bool) $this->customerOrganization->is_active,
            ]),
            'agent_profile' => $this->whenLoaded('agentProfile', fn () => [
                'id' => $this->agentProfile->id,
                'specialization_title' => $this->agentProfile->specialization_title,
                'skill_level' => $this->agentProfile->skill_level,
                'max_active_tickets' => $this->agentProfile->max_active_tickets,
                'is_available' => (bool) $this->agentProfile->is_available,
            ]),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
