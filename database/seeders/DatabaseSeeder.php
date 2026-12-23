<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            FareSeeder::class,
            NetworkSeeder::class,
        ]);
        \App\Models\Vessel::applyCounterNames();
    }
}
