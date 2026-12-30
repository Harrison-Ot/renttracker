<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Tenants', [
            'tenants' => Tenant::whereNull('left_at')->with('room')->orderBy('name')->get(),
            'rooms' => Room::orderBy('room_number')->get(['id', 'room_number', 'type', 'monthly_rent']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id', Rule::unique('tenants', 'room_id')->whereNull('left_at')],
            'name' => ['required', 'string', 'max:255'],
            'id_number' => ['required', 'string', 'max:32', Rule::unique('tenants', 'id_number')],
            'phone' => ['nullable', 'string', 'max:40'],
            'move_in_date' => ['nullable', 'date'],
            'deposit_amount' => ['required', 'numeric', 'gt:0'],
            'deposit_paid_at' => ['required', 'date'],
            'deposit_method' => ['required', Rule::in(['cash', 'mpesa', 'bank'])],
        ], ['room_id.unique' => 'This room already has a tenant. Move the current tenant out first.']);

        $room = Room::findOrFail($data['room_id']);
        if (round((float) $data['deposit_amount'], 2) !== round((float) $room->monthly_rent, 2)) {
            throw ValidationException::withMessages(['deposit_amount' => 'The deposit must equal one full month of rent for this room.']);
        }
        if (isset($data['move_in_date']) && Carbon::parse($data['deposit_paid_at'])->gt(Carbon::parse($data['move_in_date']))) {
            throw ValidationException::withMessages(['deposit_paid_at' => 'The deposit must be paid on or before the tenant’s move-in date.']);
        }

        DB::transaction(function () use ($data, $room): void {
            Tenant::create($data);
            $room->update(['occupied' => true]);
        });

        return back()->with('success', 'Tenant added and assigned to the room.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id', Rule::unique('tenants', 'room_id')->whereNull('left_at')->ignore($tenant->id)],
            'name' => ['required', 'string', 'max:255'],
            'id_number' => ['required', 'string', 'max:32', Rule::unique('tenants', 'id_number')->ignore($tenant->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'move_in_date' => ['nullable', 'date'],
        ], ['room_id.unique' => 'This room already has a tenant.']);

        $previousRoom = $tenant->room;
        DB::transaction(fn () => $tenant->update($data));
        $previousRoom?->update(['occupied' => false]);
        Room::findOrFail($data['room_id'])->update(['occupied' => true]);

        return back()->with('success', 'Tenant details updated.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $room = $tenant->room;
        $tenant->update(['left_at' => now(), 'room_id' => null]);
        $room?->update(['occupied' => false]);

        return back()->with('success', 'Tenant removed and room marked vacant.');
    }
}
