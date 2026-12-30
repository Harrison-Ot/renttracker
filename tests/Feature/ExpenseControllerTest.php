<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExpenseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_page_lists_only_expenses_for_the_selected_month(): void
    {
        Expense::factory()->create(['amount' => 1200, 'expense_date' => '2026-12-10']);
        Expense::factory()->create(['amount' => 300, 'expense_date' => '2026-12-15']);
        Expense::factory()->create(['amount' => 900, 'expense_date' => '2027-01-03']);

        $this->actingAs(User::factory()->create())->get('/expenses?period=2026-12')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Expenses')
            ->where('period', '2026-12')
            ->where('total', 1500)
            ->has('expenses', 2));
    }

    public function test_expense_can_be_recorded(): void
    {
        $this->actingAs(User::factory()->create())->post('/expenses', [
            'category' => 'utilities',
            'description' => 'Water bill',
            'amount' => 1800,
            'expense_date' => '2026-12-12',
            'payment_method' => 'mpesa',
        ])->assertRedirect('/expenses?period=2026-12');

        $this->assertDatabaseHas('expenses', [
            'category' => 'utilities',
            'description' => 'Water bill',
            'amount' => 1800,
            'payment_method' => 'mpesa',
        ]);
        $this->assertSame('2026-12-12', Expense::firstOrFail()->expense_date->toDateString());
    }

    public function test_expense_amount_must_be_positive(): void
    {
        $this->actingAs(User::factory()->create())->from('/expenses')->post('/expenses', [
            'category' => 'maintenance',
            'description' => 'Repair',
            'amount' => 0,
            'expense_date' => '2026-12-12',
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_expense_can_be_updated_and_deleted(): void
    {
        $expense = Expense::factory()->create(['amount' => 1200, 'expense_date' => '2026-12-10']);
        $user = User::factory()->create();

        $this->actingAs($user)->patch("/expenses/{$expense->id}", [
            'category' => 'repairs',
            'description' => 'Fixed kitchen sink',
            'amount' => 2200,
            'expense_date' => '2026-12-11',
            'payment_method' => 'bank',
        ])->assertRedirect('/expenses?period=2026-12');

        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'category' => 'repairs', 'amount' => 2200]);

        $this->delete("/expenses/{$expense->id}")->assertRedirect('/expenses?period=2026-12');
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }
}
