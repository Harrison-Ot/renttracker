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

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_report_summarizes_rent_payments_and_statuses(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        $paid = Room::factory()->create(['room_number' => 1, 'monthly_rent' => 8500]);
        $partial = Room::factory()->create(['room_number' => 2, 'monthly_rent' => 8500]);
        Room::factory()->create(['room_number' => 3, 'monthly_rent' => 6000, 'due_day' => 20]);
        Payment::factory()->for($paid)->create(['amount_paid' => 8500, 'period_covered' => '2026-12']);
        Payment::factory()->for($partial)->create(['amount_paid' => 3000, 'period_covered' => '2026-12']);
        Expense::factory()->create(['amount' => 2500, 'expense_date' => '2026-12-09']);
        Tenant::factory()->for($paid)->create(['deposit_amount' => 8500, 'deposit_paid_at' => '2026-12-08']);

        $this->actingAs(User::factory()->create())->get('/reports/monthly?period=2026-12')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('MonthlyReport')
            ->where('summary.expected', 23000)
            ->where('summary.collected', 11500)
            ->where('summary.outstanding', 11500)
            ->where('summary.expenses', 2500)
            ->where('summary.net', 9000)
            ->where('summary.deposits_received', 8500)
            ->where('summary.paid', 1)
            ->where('summary.partial', 1)
            ->where('summary.overdue', 0)
            ->has('rooms', 3));
    }

    public function test_monthly_report_rejects_an_invalid_period(): void
    {
        $this->actingAs(User::factory()->create())->get('/reports/monthly?period=2026-13')->assertUnprocessable();
    }

    public function test_future_month_is_unpaid_and_not_overdue_before_its_due_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->startOfDay());
        Room::factory()->create(['room_number' => 1, 'monthly_rent' => 8500]);

        $this->actingAs(User::factory()->create())->get('/reports/monthly?period=2027-01')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('MonthlyReport')
            ->where('rooms.0.status', 'unpaid')
            ->where('summary.overdue', 0));
    }

    public function test_monthly_report_exports_a_csv_download(): void
    {
        Room::factory()->create(['room_number' => 1, 'monthly_rent' => 8500]);

        $response = $this->actingAs(User::factory()->create())->get('/reports/monthly/export?period=2026-12');

        $response->assertOk();
        $response->assertDownload('rent-report-2026-12.csv');
        $response->assertStreamedContent("\xEF\xBB\xBF\"Monthly rent report\",2026-12\nRoom,Tenant,\"Expected (KSh)\",\"Collected (KSh)\",\"Balance (KSh)\",Status,\"Due date\"\n1,Unassigned,8500,0,8500,unpaid,2026-12-05\n\nTotal,,8500,0,8500\n\"Expenses (KSh)\",0\n\"Deposits received (KSh)\",0\n\"Net after expenses (KSh)\",0\n");
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition', 'attachment; filename=rent-report-2026-12.csv');
    }
}
