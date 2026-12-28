<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController
{
    public function create(Request $request): Response
    {
        return Inertia::render('PaymentCreate', ['selectedRoom' => $request->integer('room') ?: null, 'rooms' => Room::with('currentTenant')->orderBy('room_number')->get()->map(fn ($room) => ['id' => $room->id, 'number' => $room->room_number, 'rent' => (float) $room->monthly_rent, 'tenant' => $room->currentTenant?->name])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['room_id' => ['required', 'exists:rooms,id'], 'amount_paid' => ['required', 'numeric', 'gt:0'], 'payment_date' => ['required', 'date'], 'method' => ['required', 'in:cash,mpesa,bank'], 'period_covered' => ['required', 'date_format:Y-m'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $room = Room::with('currentTenant')->findOrFail($data['room_id']);
        DB::transaction(fn () => $room->payments()->create([...$data, 'tenant_id' => $room->currentTenant?->id]));
        return redirect()->route('rooms.show', $room)->with('success', 'Payment recorded.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $room = $payment->room;
        $payment->delete();
        return redirect()->route('rooms.show', $room)->with('success', 'Payment removed.');
    }
}
