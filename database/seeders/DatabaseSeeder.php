<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);

        foreach ([8500, 8500, 6000, 6000, 6000, 5500, 5500, 5500] as $index => $rent) {
            Room::firstOrCreate(['room_number' => $index + 1], ['type' => $index < 2 ? '2_bedroom' : 'bedsitter', 'monthly_rent' => $rent, 'status' => 'vacant', 'occupied' => false, 'due_day' => 5]);
        }
    }
}
