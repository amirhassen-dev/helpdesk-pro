<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Http\Exceptions\HttpResponseException;

class PaymentGateService
{
    public function ensureUnlocked(Ticket $ticket): void
    {
        if ($ticket->isPaymentUnlocked()) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Payment must be verified by Admin before proceeding.',
            'data' => null,
        ], 422));
    }
}
