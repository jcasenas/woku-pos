<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * All test accounts use the password: password
     *
     * | Role        | Username     | Password | Position           |
     * |-------------|--------------|----------|---------------------|
     * | super_admin | superadmin   | password | -                   |
     * | admin       | ceo          | password | CEO                 |
     * | admin       | marketing    | password | Marketing Manager   |
     * | admin       | operations   | password | Operations Manager  |
     * | cashier     | cashier1     | password | -                   |
     * | cashier     | cashier2     | password | -                   |
     */
    public function run(): void
    {
        // Hidden developer account
        User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'position' => null,
                'is_active' => true,
            ]
        );

        // The 3 co-owners
        $admins = [
            ['username' => 'ceo', 'name' => 'Christine Reyes', 'position' => 'CEO'],
            ['username' => 'marketing', 'name' => 'Marco Santos', 'position' => 'Marketing Manager'],
            ['username' => 'operations', 'name' => 'Angela Cruz', 'position' => 'Operations Manager'],
        ];

        foreach ($admins as $admin) {
            User::firstOrCreate(
                ['username' => $admin['username']],
                [
                    'name' => $admin['name'],
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'position' => $admin['position'],
                    'is_active' => true,
                ]
            );
        }

        // Counter staff
        $cashiers = [
            ['username' => 'cashier1', 'name' => 'Juan Dela Cruz'],
            ['username' => 'cashier2', 'name' => 'Maria Clara'],
        ];

        foreach ($cashiers as $cashier) {
            User::firstOrCreate(
                ['username' => $cashier['username']],
                [
                    'name' => $cashier['name'],
                    'password' => Hash::make('password'),
                    'role' => 'cashier',
                    'position' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}