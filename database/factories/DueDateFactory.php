<?php

namespace Database\Factories;

use App\Models\DueDate;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DueDate>
 */
class DueDateFactory extends Factory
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
            'period_covered' => fake()->date('Y-m'),
            'due_date' => fake()->date(),
        ];
    }
}
