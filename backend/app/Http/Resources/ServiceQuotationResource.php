<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ServiceQuotation
 */
class ServiceQuotationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'prepared_by' => $this->prepared_by,
            'approved_by' => $this->approved_by,
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'total_amount' => (float) $this->total_amount,
            'status' => $this->status,
            'admin_notes' => $this->admin_notes,
            'customer_notes' => $this->customer_notes,
            'valid_until' => $this->valid_until?->toDateString(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'items' => QuotationItemResource::collection($this->whenLoaded('items')),
            'prepared_by_user' => $this->whenLoaded('preparedBy', fn () => [
                'id' => $this->preparedBy->id,
                'name' => $this->preparedBy->name,
                'email' => $this->preparedBy->email,
            ]),
            'approved_by_user' => $this->whenLoaded('approvedBy', function () {
                if (! $this->approvedBy) {
                    return null;
                }

                return [
                    'id' => $this->approvedBy->id,
                    'name' => $this->approvedBy->name,
                    'email' => $this->approvedBy->email,
                ];
            }),
            'ticket' => $this->whenLoaded('ticket', fn () => [
                'id' => $this->ticket->id,
                'ticket_number' => $this->ticket->ticket_number,
                'title' => $this->ticket->title,
                'ticket_scope' => $this->ticket->ticket_scope,
                'status' => $this->ticket->status,
                'requester' => $this->ticket->relationLoaded('requester') && $this->ticket->requester
                    ? [
                        'id' => $this->ticket->requester->id,
                        'name' => $this->ticket->requester->name,
                        'email' => $this->ticket->requester->email,
                        'phone' => $this->ticket->requester->phone,
                    ]
                    : null,
            ]),
        ];
    }
}
