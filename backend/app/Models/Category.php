<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'agent_category', 'category_id', 'agent_id')
            ->using(AgentCategory::class)
            ->where('role', 'agent')
            ->where('is_active', true)
            ->withTimestamps();
    }

    public function allAgents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'agent_category', 'category_id', 'agent_id')
            ->using(AgentCategory::class)
            ->withTimestamps();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
