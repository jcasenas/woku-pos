<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Password hashing is handled by the 'hashed' cast on the User model —
     * do NOT wrap these in Hash::make().
     */
    public function run(): void
    {
        // Hidden developer account — never surfaced in admin UI
        User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'name'      => 'Super Admin',
                'password'  => 'password',
                'role'      => 'super_admin',
                'position'  => null,
                'is_active' => true,
            ]
        );

        // The 3 co-owners
        $admins = [
            ['username' => 'ceo',        'name' => 'Rafael Lopez',  'position' => 'CEO',                'is_lead_admin' => true],
            ['username' => 'marketing',  'name' => 'Jibriel Palalisan', 'position' => 'Marketing Manager',  'is_lead_admin' => false],
            ['username' => 'operations', 'name' => 'John Kyle Chiongson',   'position' => 'Operations Manager', 'is_lead_admin' => false],
        ];

        foreach ($admins as $admin) {
            User::firstOrCreate(
                ['username' => $admin['username']],
                [
                    'name'          => $admin['name'],
                    'password'      => 'password',
                    'role'          => 'admin',
                    'position'      => $admin['position'],
                    'is_lead_admin' => $admin['is_lead_admin'],
                    'is_active'     => true,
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
                    'name'      => $cashier['name'],
                    'password'  => 'password', // change before deploy
                    'role'      => 'cashier',
                    'position'  => null,
                    'is_active' => true,
                ]
            );
        }
    }
}