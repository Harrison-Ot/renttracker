<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function __invoke(): Response
    {
        $month = now()->format('Y-m');
        $rooms = Room::with(['currentTenant', 'payments' => fn ($query) => $query->where('period_covered', $month)])->orderBy('room_number')->get();
        $cards = $rooms->map(function (Room $room) {
            $paid = (float) $room->payments->sum('amount_paid');
            $dueDate = now()->startOfMonth()->addDays($room->due_day - 1);
            $balance = max(0, (float) $room->monthly_rent - $paid);
            $status = $balance <= 0 ? 'paid' : ($dueDate->isPast() ? 'overdue' : ($paid > 0 ? 'partial' : 'unpaid'));
            return ['id' => $room->id, 'number' => $room->room_number, 'type' => $room->type, 'rent' => (float) $room->monthly_rent, 'tenant' => $room->currentTenant?->name, 'paid' => $paid, 'balance' => $balance, 'due_date' => $dueDate->toDateString(), 'status' => $status];
        });
        $trend = collect(range(5, 0))->map(function ($offset) {
            $date = now()->startOfMonth()->subMonths($offset);
            $expected = (float) Room::sum('monthly_rent');
            $collected = (float) \App\Models\Payment::where('period_covered', $date->format('Y-m'))->sum('amount_paid');
            return ['month' => $date->format('M'), 'expected' => $expected, 'collected' => $collected];
        });

        return Inertia::render('Dashboard', ['month' => now()->format('F Y'), 'summary' => ['expected' => (float) $rooms->sum('monthly_rent'), 'collected' => (float) $cards->sum('paid'), 'outstanding' => (float) $cards->sum('balance'), 'overdue' => $cards->where('status', 'overdue')->count()], 'rooms' => $cards, 'trend' => $trend]);
    }
}
