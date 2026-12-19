<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default admin user if not exists
        User::firstOrCreate(
            ['email' => 'admin@inventory.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create sample staff user
        User::firstOrCreate(
            ['email' => 'staff@inventory.com'],
            [
                'name' => 'Staff Member',
                'password' => Hash::make('staff123'),
                'role' => 'staff',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Admin and Staff users created successfully!');
        $this->command->info('Admin: admin@inventory.com / admin123');
        $this->command->info('Staff: staff@inventory.com / staff123');
    }
}
