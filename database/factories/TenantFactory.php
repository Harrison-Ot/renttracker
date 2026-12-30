<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'name' => fake()->name(),
            'id_number' => fake()->unique()->numerify('########'),
            'phone' => fake()->phoneNumber(),
            'move_in_date' => fake()->date(),
            'deposit_amount' => 6000,
            'deposit_paid_at' => fake()->date(),
            'deposit_method' => 'mpesa',
        ];
    }
}
