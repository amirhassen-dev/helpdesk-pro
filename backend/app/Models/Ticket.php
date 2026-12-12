<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ticket_number',
        'requester_id',
        'agent_id',
        'category_id',
        'customer_organization_id',
        'service_location_id',
        'ticket_scope',
        'title',
        'description',
        'priority',
        'status',
        'preferred_support_method',
        'support_method',
        'support_method_reason',
        'contact_phone',
        'root_cause',
        'resolution_notes',
        'resolved_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function customerOrganization(): BelongsTo
    {
        return $this->belongsTo(CustomerOrganization::class);
    }

    public function serviceLocation(): BelongsTo
    {
        return $this->belongsTo(ServiceLocation::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(ServiceQuotation::class, 'ticket_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'ticket_id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class, 'ticket_id')->latestOfMany();
    }

    public function isPaymentUnlocked(): bool
    {
        if ($this->ticket_scope === 'internal') {
            return true;
        }

        if ($this->relationLoaded('payments')) {
            return $this->payments->contains('payment_status', 'paid');
        }

        if ($this->relationLoaded('latestPayment')) {
            return $this->latestPayment?->payment_status === 'paid';
        }

        return $this->payments()->where('payment_status', 'paid')->exists();
    }

    public function resolvedPaymentStatus(): string
    {
        if ($this->ticket_scope === 'internal') {
            return 'not_required';
        }

        if ($this->relationLoaded('latestPayment')) {
            return $this->latestPayment?->payment_status ?? 'unpaid';
        }

        if ($this->relationLoaded('payments')) {
            return $this->payments->sortByDesc('id')->first()?->payment_status ?? 'unpaid';
        }

        return $this->payments()->latest('id')->value('payment_status') ?? 'unpaid';
    }
}
