<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateRoomDueDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_date_requires_a_valid_month_and_date(): void
    {
        $this->actingAs(User::factory()->create());
        $room = Room::factory()->create();

        $response = $this->from("/rooms/{$room->id}")->patch("/rooms/{$room->id}/due-date", [
            'period_covered' => 'December 2026',
            'due_date' => 'not-a-date',
        ]);

        $response->assertSessionHasErrors(['period_covered', 'due_date']);
        $this->assertDatabaseCount('due_dates', 0);
    }
}
