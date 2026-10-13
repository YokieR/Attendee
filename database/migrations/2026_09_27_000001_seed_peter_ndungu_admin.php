<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // Explicitly inserts / updates Peter Ndungu into the `users` database table as System Admin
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

    public function down(): void
    {
        // No-op
    }
};
