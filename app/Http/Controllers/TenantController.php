<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Tenants', [
            'tenants' => Tenant::with('room')->orderBy('name')->get(),
            'rooms' => Room::orderBy('room_number')->get(['id', 'room_number', 'type', 'monthly_rent']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id', Rule::unique('tenants', 'room_id')],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'move_in_date' => ['nullable', 'date'],
        ], ['room_id.unique' => 'This room already has a tenant. Move the current tenant out first.']);

        Tenant::create($data);
        Room::findOrFail($data['room_id'])->update(['occupied' => true]);

        return back()->with('success', 'Tenant added and assigned to the room.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id', Rule::unique('tenants', 'room_id')->ignore($tenant->id)],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'move_in_date' => ['nullable', 'date'],
        ], ['room_id.unique' => 'This room already has a tenant.']);

        $previousRoom = $tenant->room;
        $tenant->update($data);
        $previousRoom?->update(['occupied' => false]);
        Room::findOrFail($data['room_id'])->update(['occupied' => true]);

        return back()->with('success', 'Tenant details updated.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $room = $tenant->room;
        $tenant->delete();
        $room?->update(['occupied' => false]);

        return back()->with('success', 'Tenant removed and room marked vacant.');
    }
}
