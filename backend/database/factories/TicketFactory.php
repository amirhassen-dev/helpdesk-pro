<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    private static int $sequence = 1000;

    public function definition(): array
    {
        self::$sequence++;

        return [
            'ticket_number' => sprintf('TKT-%s-%05d', now()->format('Y'), self::$sequence),
            'requester_id' => User::factory(),
            'agent_id' => null,
            'category_id' => Category::factory(),
            'customer_organization_id' => null,
            'service_location_id' => null,
            'ticket_scope' => 'external',
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'priority' => 'medium',
            'status' => 'open',
            'preferred_support_method' => 'no_preference',
            'support_method' => null,
            'support_method_reason' => null,
            'contact_phone' => '+2519' . fake()->numerify('########'),
        ];
    }
}
