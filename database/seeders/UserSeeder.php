<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminPassword = config('app.admin_password');
        if (blank($adminPassword)) {
            return;
        }

        User::firstOrCreate(
            ['email' => config('app.admin_email')],
            [
                'name' => 'CampusConnect Admin',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
            ]
        );
    }
}
