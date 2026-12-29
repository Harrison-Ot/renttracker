<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'james.odhiambo@example.com'],
            ['name' => 'James Odhiambo', 'password' => 'Rentwise2026!'],
        );
    }
}
