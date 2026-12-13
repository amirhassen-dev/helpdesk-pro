<?php

namespace Database\Factories;

use App\Models\ServiceQuotation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceQuotation>
 */
class ServiceQuotationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'prepared_by' => User::factory(['role' => 'agent', 'user_type' => 'internal']),
            'approved_by' => null,
            'subtotal' => 1000.00,
            'discount' => 0.00,
            'total_amount' => 1000.00,
            'status' => 'pending_admin',
            'valid_until' => now()->addDays(7)->toDateString(),
        ];
    }
}
