<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Http\Exceptions\HttpResponseException;

class PaymentGateService
{
    public function ensureUnlocked(
        Ticket $ticket,
        string $message = 'Payment must be verified by Admin before proceeding.'
    ): void {
        if ($ticket->isPaymentUnlocked()) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], 422));
    }
}
