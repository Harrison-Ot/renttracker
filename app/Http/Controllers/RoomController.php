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
        $due = now()->startOfMonth()->addDays($room->due_day - 1);
        return Inertia::render('RoomShow', ['room' => ['id' => $room->id, 'number' => $room->room_number, 'type' => $room->type, 'rent' => (float) $room->monthly_rent, 'due_day' => $room->due_day, 'tenant' => $room->currentTenant, 'paid' => $paid, 'balance' => max(0, (float) $room->monthly_rent - $paid), 'due_date' => $due->toDateString(), 'status' => $paid >= (float) $room->monthly_rent ? 'paid' : ($due->isPast() ? 'overdue' : ($paid > 0 ? 'partial' : 'unpaid'))], 'payments' => $room->payments, 'requests' => $room->latePaymentRequests]);
    }

    public function updateDueDate(Request $request, Room $room): RedirectResponse
    {
        $room->update($request->validate(['due_day' => ['required', 'integer', 'min:1', 'max:28']]));
        return back()->with('success', 'Due date updated.');
    }

    public function requestLatePayment(Room $room): RedirectResponse
    {
        $room->load('currentTenant');
        $month = now()->format('Y-m');
        $paid = (float) $room->payments()->where('period_covered', $month)->sum('amount_paid');
        abort_unless(now()->startOfMonth()->addDays($room->due_day - 1)->isPast() && $paid < (float) $room->monthly_rent, 422);
        $balance = (float) $room->monthly_rent - $paid;
        $room->latePaymentRequests()->create(['tenant_id' => $room->currentTenant?->id, 'message' => 'Hello '.($room->currentTenant?->name ?? 'tenant').', rent of KSh '.number_format($balance).' for '.now()->format('F Y').' is outstanding. Please arrange payment. Thank you.', 'sent_at' => now(), 'status' => 'pending']);
        return back()->with('success', 'Late payment reminder logged.');
    }
}
