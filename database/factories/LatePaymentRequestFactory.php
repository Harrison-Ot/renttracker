<?php

namespace Database\Factories;

use App\Models\LatePaymentRequest;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LatePaymentRequest>
 */
class LatePaymentRequestFactory extends Factory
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
            'message' => 'Rent payment reminder.',
            'sent_at' => now(),
            'status' => 'pending',
        ];
    }
}
