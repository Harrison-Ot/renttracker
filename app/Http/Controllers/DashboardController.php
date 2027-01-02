<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function __invoke(): Response
    {
        $month = now()->format('Y-m');
        $rooms = Room::where('status', '!=', 'maintenance')->with(['currentTenant', 'dueDates' => fn ($query) => $query->where('period_covered', $month), 'payments' => fn ($query) => $query->where('period_covered', $month)])->orderBy('room_number')->get();
        $cards = $rooms->map(function (Room $room) {
            $paid = (float) $room->payments->sum('amount_paid');
            $dueDate = $room->dueDates->first()?->due_date ?? now()->startOfMonth()->addDays($room->due_day - 1)->toDateString();
            $balance = max(0, (float) $room->monthly_rent - $paid);
            $status = $balance <= 0 ? 'paid' : (now()->toDateString() > $dueDate ? 'overdue' : ($paid > 0 ? 'partial' : 'unpaid'));

            return ['id' => $room->id, 'number' => $room->room_number, 'type' => $room->type, 'rent' => (float) $room->monthly_rent, 'tenant' => $room->currentTenant?->name, 'paid' => $paid, 'balance' => $balance, 'due_date' => $dueDate, 'status' => $status];
        });
        $monthlyRent = (float) $rooms->sum('monthly_rent');
        $trend = collect(range(5, 0))->map(function ($offset) use ($monthlyRent) {
            $date = now()->startOfMonth()->subMonths($offset);
            $expected = $monthlyRent;
            $collected = (float) Payment::where('period_covered', $date->format('Y-m'))->sum('amount_paid');

            return ['month' => $date->format('M'), 'expected' => $expected, 'collected' => $collected];
        });
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $expenses = (float) Expense::whereBetween('expense_date', [$monthStart, $monthEnd])->sum('amount');
        $collected = (float) $cards->sum('paid');
        $depositTotal = (float) Tenant::sum('deposit_amount');
        $greetingHour = now('Africa/Nairobi')->hour;
        $greeting = $greetingHour < 12 ? 'Good morning' : ($greetingHour < 17 ? 'Good afternoon' : 'Good evening');

        return Inertia::render('Dashboard', ['month' => now()->format('F Y'), 'greeting' => $greeting, 'summary' => ['expected' => $monthlyRent, 'collected' => $collected, 'outstanding' => (float) $cards->sum('balance'), 'expenses' => $expenses, 'net' => $collected - $expenses, 'deposit_total' => $depositTotal, 'overdue' => $cards->where('status', 'overdue')->count()], 'rooms' => $cards, 'trend' => $trend]);
    }
}
