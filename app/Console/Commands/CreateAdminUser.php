<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateAdminUser extends Command
{
    protected $signature = 'make:admin {email=admin@test.com} {password=password}';
    protected $description = 'Create an admin user for testing';

    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');

        // Create or get admin role
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        // Create or update user
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin User',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        // Assign admin role
        $user->assignRole('admin');

        $this->info("Admin user created successfully!");
        $this->info("Email: {$email}");
        $this->info("Password: {$password}");

        return 0;
    }
}
