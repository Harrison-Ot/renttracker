<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_number' => fake()->unique()->numberBetween(1, 99),
            'type' => 'bedsitter',
            'monthly_rent' => 6000,
            'status' => 'occupied',
            'occupied' => false,
            'due_day' => 5,
        ];
    }
}
