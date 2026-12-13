<?php

namespace Database\Factories;

use App\Models\ServiceLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceLocation>
 */
class ServiceLocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'city' => 'Addis Ababa',
            'sub_city' => fake()->randomElement(['Bole', 'Kirkos', 'Yeka', 'Arada']),
            'woreda' => fake()->numerify('0#'),
            'house_number' => 'H-' . fake()->numerify('###'),
            'address' => fake()->streetAddress(),
            'additional_information' => null,
        ];
    }
}
