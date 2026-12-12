<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'quotation_id' => $this->quotation_id,
            'total_amount' => (float) $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'transaction_reference' => $this->transaction_reference,
            'verified_by' => $this->verified_by,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'verified_by_user' => $this->whenLoaded('verifiedBy', function () {
                if (! $this->verifiedBy) {
                    return null;
                }

                return [
                    'id' => $this->verifiedBy->id,
                    'name' => $this->verifiedBy->name,
                    'email' => $this->verifiedBy->email,
                ];
            }),
            'quotation' => $this->whenLoaded('quotation', fn () => [
                'id' => $this->quotation->id,
                'subtotal' => (float) $this->quotation->subtotal,
                'discount' => (float) $this->quotation->discount,
                'total_amount' => (float) $this->quotation->total_amount,
                'status' => $this->quotation->status,
                'valid_until' => $this->quotation->valid_until?->toDateString(),
            ]),
            'transactions' => PaymentTransactionResource::collection($this->whenLoaded('transactions')),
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
