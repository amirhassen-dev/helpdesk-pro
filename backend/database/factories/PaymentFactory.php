<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'quotation_id' => null,
            'total_amount' => 1000.00,
            'payment_method' => 'telebirr',
            'payment_status' => 'unpaid',
            'transaction_reference' => null,
            'verified_by' => null,
            'paid_at' => null,
        ];
    }
}
