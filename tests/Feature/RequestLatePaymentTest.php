<?php

namespace Tests\Feature;

use App\Models\LatePaymentRequest;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestLatePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_unpaid_room_creates_a_dated_reminder(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));
        $room = Room::factory()->create(['monthly_rent' => 8500, 'due_day' => 5]);
        $tenant = Tenant::factory()->for($room)->create(['name' => 'Amina Wanjiku']);

        $this->post("/rooms/{$room->id}/late-request")->assertRedirect();

        $this->assertDatabaseHas('late_payment_requests', [
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
            'status' => 'pending',
            'message' => 'Hello Amina Wanjiku, rent of KSh 8,500 for December 2026 is outstanding. Please arrange payment. Thank you.',
        ]);
    }

    public function test_room_that_is_not_overdue_cannot_create_a_reminder(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo(now()->setDate(2026, 12, 3)->startOfDay());
        $room = Room::factory()->create(['due_day' => 5]);

        $this->post("/rooms/{$room->id}/late-request")->assertUnprocessable();

        $this->assertDatabaseCount('late_payment_requests', 0);
    }

    public function test_duplicate_pending_reminder_is_not_created_twice_on_one_day(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));
        $room = Room::factory()->create(['due_day' => 5]);
        LatePaymentRequest::factory()->for($room)->create(['sent_at' => now()->startOfDay(), 'status' => 'pending']);

        $this->post("/rooms/{$room->id}/late-request")->assertRedirect();

        $this->assertDatabaseCount('late_payment_requests', 1);
    }
}
