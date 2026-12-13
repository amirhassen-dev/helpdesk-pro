<?php

namespace Database\Factories;

use App\Models\CustomerOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerOrganization>
 */
class CustomerOrganizationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_name' => fake()->unique()->company() . ' PLC',
            'contact_email' => fake()->unique()->companyEmail(),
            'contact_phone' => '+2519' . fake()->numerify('########'),
            'address' => fake()->streetAddress() . ', Addis Ababa',
            'is_active' => true,
        ];
    }
}
