<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the demo accounts used by the Vue client.
     *
     * Every account uses the password "password". The manager/director links
     * mirror the approval chain so the portal can be exercised end-to-end.
     *
     * @return void
     */
    public function run()
    {
        $password = Hash::make('password');

        $manager = User::updateOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Priya Nair',
                'password' => $password,
                'employee_code' => 'EMP-1001',
                'department' => 'Operations',
                'designation' => 'Operations Manager',
                'role' => 'manager',
                'manager_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'director@example.com'],
            [
                'name' => 'Rohan Desai',
                'password' => $password,
                'employee_code' => 'EMP-2001',
                'department' => 'Finance',
                'designation' => 'Finance Director',
                'role' => 'director',
                'manager_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'employee@example.com'],
            [
                'name' => 'Aarav Mehta',
                'password' => $password,
                'employee_code' => 'EMP-3001',
                'department' => 'Procurement',
                'designation' => 'Procurement Executive',
                'role' => 'employee',
                'manager_id' => $manager->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'legal@example.com'],
            [
                'name' => 'Meera Iyer',
                'password' => $password,
                'employee_code' => 'EMP-4001',
                'department' => 'Legal',
                'designation' => 'Legal Counsel',
                'role' => 'legal',
                'manager_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'md@example.com'],
            [
                'name' => 'Vikram Shah',
                'password' => $password,
                'employee_code' => 'EMP-5001',
                'department' => 'Executive',
                'designation' => 'Managing Director',
                'role' => 'md',
                'manager_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'System Administrator',
                'password' => $password,
                'employee_code' => 'EMP-9001',
                'department' => 'IT',
                'designation' => 'Administrator',
                'role' => 'admin',
                'manager_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Administrator',
                'password' => $password,
                'employee_code' => 'EMP-0001',
                'department' => 'IT',
                'designation' => 'Super Administrator',
                'role' => 'super_admin',
                'manager_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->call(AgreementSeeder::class);
    }
}
