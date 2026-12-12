<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\CustomerOrganization
 */
class CustomerOrganizationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_name' => $this->organization_name,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'address' => $this->address,
            'is_active' => (bool) $this->is_active,
            'users_count' => $this->when(isset($this->users_count), fn () => (int) $this->users_count),
            'tickets_count' => $this->when(isset($this->tickets_count), fn () => (int) $this->tickets_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
