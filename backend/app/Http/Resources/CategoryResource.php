<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,
            'tickets_count' => $this->when(isset($this->tickets_count), fn () => (int) $this->tickets_count),
            'agents_count' => $this->when(isset($this->agents_count), fn () => (int) $this->agents_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
