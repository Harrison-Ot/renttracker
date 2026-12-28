<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'tenant_id' => null,
            'amount_paid' => 1000,
            'payment_date' => fake()->date(),
            'method' => 'mpesa',
            'period_covered' => fake()->date('Y-m'),
            'notes' => null,
        ];
    }
}
