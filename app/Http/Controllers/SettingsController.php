<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Settings', [
            'settings' => ['default_due_day' => (int) (Setting::where('key', 'default_due_day')->value('value') ?? 5)],
            'rooms' => Room::orderBy('room_number')->get(['id', 'room_number', 'due_day']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ]);

        DB::transaction(function () use ($data): void {
            Setting::updateOrCreate(['key' => 'default_due_day'], ['value' => (string) $data['default_due_day']]);
            Room::where('status', '!=', 'maintenance')->update(['due_day' => $data['default_due_day']]);
        });

        return back()->with('success', 'Default rent due date updated.');
    }
}
