<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Inserts / updates Peter Ndungu into the `users` table as System Admin
        User::updateOrCreate(
            ['email' => 'kiprotichmeshack173@gmail.com'],
            [
                'name' => 'Peter Ndungu',
                'email' => 'kiprotichmeshack173@gmail.com',
                'email_verified_at' => now(),
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'is_verified' => true,
                'staff_id' => 'ADM-001'
            ]
        );
    }
}
