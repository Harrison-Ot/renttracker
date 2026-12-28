<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoomController
{
    public function show(Room $room): Response
    {
        $room->load(['currentTenant', 'payments' => fn ($query) => $query->with('tenant')->latest('payment_date'), 'latePaymentRequests' => fn ($query) => $query->latest()]);
        $month = now()->format('Y-m');
        $paid = (float) $room->payments->where('period_covered', $month)->sum('amount_paid');
        $due = $room->dueDates()->where('period_covered', $month)->value('due_date')
            ?? now()->startOfMonth()->addDays($room->due_day - 1)->toDateString();
        $currentRentPeriod = now()->format('Y-m') >= $month;
        $status = $paid >= (float) $room->monthly_rent
            ? 'paid'
            : ($currentRentPeriod && now()->toDateString() > $due ? 'overdue' : ($paid > 0 ? 'partial' : 'unpaid'));
        $balanceHistory = collect(range(5, 0))->map(function (int $offset) use ($room): array {
            $date = now()->startOfMonth()->subMonths($offset);
            $period = $date->format('Y-m');
            $paid = (float) $room->payments->where('period_covered', $period)->sum('amount_paid');

            return ['month' => $date->format('M'), 'expected' => (float) $room->monthly_rent, 'collected' => $paid, 'balance' => max(0, (float) $room->monthly_rent - $paid)];
        });

        $dueDate = now()->parse($due);

        return Inertia::render('RoomShow', ['room' => ['id' => $room->id, 'number' => $room->room_number, 'type' => $room->type, 'rent' => (float) $room->monthly_rent, 'due_day' => $room->due_day, 'tenant' => $room->currentTenant, 'paid' => $paid, 'balance' => max(0, (float) $room->monthly_rent - $paid), 'due_date' => $dueDate->toDateString(), 'status' => $status], 'payments' => $room->payments, 'requests' => $room->latePaymentRequests, 'balanceHistory' => $balanceHistory]);
    }

    public function updateDueDate(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'period_covered' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ]);

        abort_unless(substr($data['due_date'], 0, 7) === $data['period_covered'], 422);

        $room->dueDates()->updateOrCreate(
            ['period_covered' => $data['period_covered']],
            ['due_date' => $data['due_date']],
        );

        return back()->with('success', 'Due date updated.');
    }

    public function requestLatePayment(Room $room): RedirectResponse
    {
        $room->load('currentTenant');
        $month = now()->format('Y-m');
        $paid = (float) $room->payments()->where('period_covered', $month)->sum('amount_paid');
        $dueDate = $room->dueDates()->where('period_covered', $month)->value('due_date')
            ?? now()->startOfMonth()->addDays($room->due_day - 1)->toDateString();
        abort_unless(now()->format('Y-m') >= $month && now()->toDateString() > $dueDate && $paid < (float) $room->monthly_rent, 422);
        $balance = (float) $room->monthly_rent - $paid;
        if ($room->latePaymentRequests()->where('status', 'pending')->whereDate('sent_at', now()->toDateString())->exists()) {
            return back()->with('success', 'A reminder for this room is already logged today.');
        }
        $room->latePaymentRequests()->create(['tenant_id' => $room->currentTenant?->id, 'message' => 'Hello '.($room->currentTenant?->name ?? 'tenant').', rent of KSh '.number_format($balance).' for '.now()->format('F Y').' is outstanding. Please arrange payment. Thank you.', 'sent_at' => now(), 'status' => 'pending']);

        return back()->with('success', 'Late payment reminder logged.');
    }
}
