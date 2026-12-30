<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $period = (string) $request->query('period', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1, 422);

        $month = Carbon::parse($period.'-01');
        $expenses = Expense::whereBetween('expense_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Expenses', [
            'period' => $period,
            'expenses' => $expenses,
            'total' => (float) $expenses->sum('amount'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedExpense($request);
        Expense::create($data);

        return redirect()->route('expenses.index', ['period' => substr($data['expense_date'], 0, 7)])->with('success', 'Expense recorded.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $data = $this->validatedExpense($request);
        $expense->update($data);

        return redirect()->route('expenses.index', ['period' => substr($data['expense_date'], 0, 7)])->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $period = $expense->expense_date->format('Y-m');
        $expense->delete();

        return redirect()->route('expenses.index', ['period' => $period])->with('success', 'Expense removed.');
    }

    /**
     * @return array{category: string, description: string, amount: numeric, expense_date: string, payment_method: string}
     */
    private function validatedExpense(Request $request): array
    {
        return $request->validate([
            'category' => ['required', 'string', Rule::in(['maintenance', 'utilities', 'cleaning', 'repairs', 'rates', 'other'])],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(['cash', 'mpesa', 'bank'])],
        ]);
    }
}
