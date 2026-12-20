<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@launchfinder.local'],
            ['name' => 'সিস্টেম অ্যাডমিন', 'password' => 'admin12345', 'is_admin' => true],
        );
    }
}
