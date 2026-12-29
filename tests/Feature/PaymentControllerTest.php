<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_payment_is_recorded_for_the_room_and_current_tenant(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        $room = Room::factory()->create(['monthly_rent' => 8500]);
        $tenant = Tenant::factory()->for($room)->create(['name' => 'Amina Wanjiku']);

        $response = $this->actingAs(User::factory()->create())->post('/payments', [
            'room_id' => $room->id,
            'amount_paid' => 3000,
            'payment_date' => '2026-12-08',
            'method' => 'mpesa',
            'period_covered' => '2026-12',
            'notes' => 'QX43AB',
        ]);

        $response->assertRedirectToRoute('rooms.show', $room);
        $payment = Payment::firstOrFail();
        $this->assertModelExists($payment);
        $this->assertDatabaseHas('payments', [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'amount_paid' => 3000,
            'period_covered' => '2026-12',
            'notes' => 'QX43AB',
        ]);
    }

    public function test_payment_form_rejects_non_positive_amount(): void
    {
        $room = Room::factory()->create();

        $response = $this->actingAs(User::factory()->create())->from('/payments/create')->post('/payments', [
            'room_id' => $room->id,
            'amount_paid' => 0,
            'payment_date' => '2026-12-08',
            'method' => 'mpesa',
            'period_covered' => '2026-12',
        ]);

        $response->assertSessionHasErrors(['amount_paid' => 'The amount paid field must be greater than 0.']);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_can_be_corrected_and_removed(): void
    {
        $room = Room::factory()->create();
        $payment = Payment::factory()->for($room)->create(['amount_paid' => 1000]);

        $response = $this->actingAs(User::factory()->create())->patch("/payments/{$payment->id}", [
            'amount_paid' => 1500,
            'payment_date' => '2026-12-09',
            'method' => 'bank',
            'period_covered' => '2026-12',
            'notes' => 'Corrected receipt',
        ]);

        $response->assertRedirectToRoute('rooms.show', $room);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'amount_paid' => 1500, 'method' => 'bank', 'notes' => 'Corrected receipt']);

        $this->actingAs(User::factory()->create())->delete("/payments/{$payment->id}")->assertRedirectToRoute('rooms.show', $room);
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }
}
