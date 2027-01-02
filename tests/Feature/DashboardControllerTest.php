<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reports_expected_collected_outstanding_and_overdue_rooms(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        $paidRoom = Room::factory()->create(['room_number' => 1, 'monthly_rent' => 8500]);
        $partialRoom = Room::factory()->create(['room_number' => 2, 'monthly_rent' => 8500, 'due_day' => 15]);
        $overdueRoom = Room::factory()->create(['room_number' => 3, 'monthly_rent' => 6000]);
        Room::factory()->create(['room_number' => 4, 'monthly_rent' => 6000, 'due_day' => 15]);
        Payment::factory()->for($paidRoom)->create(['amount_paid' => 8500, 'period_covered' => '2026-12']);
        Payment::factory()->for($partialRoom)->create(['amount_paid' => 3000, 'period_covered' => '2026-12']);
        Expense::factory()->create(['amount' => 1250, 'expense_date' => '2026-12-09']);
        Tenant::factory()->for($paidRoom)->create(['deposit_amount' => 8500]);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('summary.expected', 29000)
            ->where('summary.collected', 11500)
            ->where('summary.outstanding', 17500)
            ->where('summary.expenses', 1250)
            ->where('summary.net', 10250)
            ->where('summary.deposit_total', 8500)
            ->where('summary.overdue', 1)
            ->where('rooms.0.status', 'paid')
            ->where('rooms.1.status', 'partial')
            ->where('rooms.2.status', 'overdue')
            ->has('trend', 6));
    }

    public function test_seeded_rooms_have_the_requested_rents_and_types(): void
    {
        $this->seed();

        $this->assertDatabaseCount('rooms', 8);
        $this->assertDatabaseHas('rooms', ['room_number' => 1, 'type' => '2_bedroom', 'monthly_rent' => 8500]);
        $this->assertDatabaseHas('rooms', ['room_number' => 3, 'type' => 'bedsitter', 'monthly_rent' => 6000]);
        $this->assertDatabaseHas('rooms', ['room_number' => 8, 'type' => 'bedsitter', 'monthly_rent' => 5500]);
    }

    public function test_dashboard_greeting_uses_nairobi_local_time(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 29)->setTime(16, 39));

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('greeting', 'Good evening'));
    }
}
