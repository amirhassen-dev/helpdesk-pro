<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class AgentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $activeCount = (int) ($this->active_tickets_count ?? 0);
        $maxActive = $this->agentProfile?->max_active_tickets;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'user_type' => $this->user_type,
            'department_id' => $this->department_id,
            'is_active' => (bool) $this->is_active,
            'active_tickets_count' => $activeCount,
            'is_overloaded' => $maxActive !== null ? $activeCount >= $maxActive : false,
            'agent_profile' => $this->whenLoaded('agentProfile', fn () => [
                'id' => $this->agentProfile->id,
                'specialization_title' => $this->agentProfile->specialization_title,
                'skill_level' => $this->agentProfile->skill_level,
                'max_active_tickets' => (int) $this->agentProfile->max_active_tickets,
                'is_available' => (bool) $this->agentProfile->is_available,
            ]),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'is_active' => (bool) $category->is_active,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
