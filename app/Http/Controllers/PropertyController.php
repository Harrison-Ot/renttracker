<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Properties', [
            'rooms' => Room::with('currentTenant')->orderBy('room_number')->get()->map(fn (Room $room): array => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'type' => $room->type,
                'monthly_rent' => $room->monthly_rent,
                'status' => $room->status,
                'current_tenant' => $room->currentTenant?->only('id', 'name'),
            ]),
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['2_bedroom', 'bedsitter'])],
            'monthly_rent' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'status' => ['required', Rule::in(['occupied', 'vacant', 'maintenance'])],
        ]);

        abort_if($data['status'] === 'vacant' && $room->currentTenant()->exists(), 422, 'Move the current tenant out before marking this room vacant.');
        abort_if($data['status'] === 'occupied' && ! $room->currentTenant()->exists(), 422, 'Assign a tenant before marking this room occupied.');

        $room->update([...$data, 'occupied' => $data['status'] === 'occupied']);

        return back()->with('success', 'Room details updated.');
    }
}
