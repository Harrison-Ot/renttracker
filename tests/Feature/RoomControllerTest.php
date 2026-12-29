<?php

namespace Tests\Feature;

use App\Models\DueDate;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoomControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_report_shows_current_balance_and_six_month_history(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        $room = Room::factory()->create(['monthly_rent' => 8500, 'due_day' => 5]);
        $room->payments()->create(['amount_paid' => 3000, 'payment_date' => '2026-12-08', 'method' => 'mpesa', 'period_covered' => '2026-12']);
        DueDate::factory()->for($room)->create(['period_covered' => '2026-12', 'due_date' => '2026-12-15']);

        $this->actingAs(User::factory()->create())->get("/rooms/{$room->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('RoomShow')
                ->where('room.paid', 3000)
                ->where('room.balance', 5500)
                ->where('room.due_date', '2026-12-15')
                ->where('room.status', 'partial')
                ->has('balanceHistory', 6));
    }

    public function test_due_date_is_saved_for_the_selected_period(): void
    {
        $room = Room::factory()->create();

        $response = $this->actingAs(User::factory()->create())->patch("/rooms/{$room->id}/due-date", [
            'period_covered' => '2026-12',
            'due_date' => '2026-12-19',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('due_dates', ['room_id' => $room->id, 'period_covered' => '2026-12', 'due_date' => '2026-12-19 00:00:00']);
    }

    public function test_due_date_rejects_a_date_in_another_month(): void
    {
        $room = Room::factory()->create();

        $response = $this->actingAs(User::factory()->create())->from("/rooms/{$room->id}")->patch("/rooms/{$room->id}/due-date", [
            'period_covered' => '2026-12',
            'due_date' => '2027-01-05',
        ]);

        $response->assertUnprocessable();
        $this->assertDatabaseCount('due_dates', 0);
    }
}
