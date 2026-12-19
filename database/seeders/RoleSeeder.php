<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Roles (Manual Insert to bypass class loading issues)
        $adminRoleId = DB::table('roles')->insertGetId([
            'name' => 'admin',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $staffRoleId = DB::table('roles')->insertGetId([
            'name' => 'staff',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Create Default Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'), // Default password
                'email_verified_at' => now(),
            ]
        );
        
        // Manual Assign Role
        DB::table('model_has_roles')->insert([
            'role_id' => $adminRoleId,
            'model_type' => User::class,
            'model_id' => $admin->id,
        ]);

        // 4. Create Default Staff User
        $staff = User::firstOrCreate(
            ['email' => 'staff@example.com'],
            [
                'name' => 'Gudang Staff',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        DB::table('model_has_roles')->insert([
            'role_id' => $staffRoleId,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);
    }
}
