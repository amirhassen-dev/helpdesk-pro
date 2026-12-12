<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Notification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'ticket_id' => $this->ticket_id,
            'title' => $this->title,
            'message' => $this->message,
            'is_read' => (bool) $this->is_read,
            'created_at' => $this->created_at?->toIso8601String(),
            'ticket' => $this->whenLoaded('ticket', function () {
                if (! $this->ticket) {
                    return null;
                }

                return [
                    'id' => $this->ticket->id,
                    'ticket_number' => $this->ticket->ticket_number,
                    'title' => $this->ticket->title,
                    'status' => $this->ticket->status,
                ];
            }),
        ];
    }
}
