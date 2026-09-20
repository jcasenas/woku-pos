<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Starter accounts, one or more per role. Everyone starts with the same password
     * (SEED_PASSWORD in .env, or "password" if it isn't set), so change them after the
     * first login: Users > Reset Password.
     *
     * Safe to run again: an account that already exists is left exactly as it is.
     */
    public function run(): void
    {
        $password = Hash::make(env('SEED_PASSWORD', 'password'));

        $accounts = [
            // Hidden developer account. Only this role can add or edit admins.
            ['username' => 'developer', 'name' => 'Developer', 'role' => 'super_admin', 'position' => null],

            // The three co-owners
            ['username' => 'ceo', 'name' => 'CEO', 'role' => 'admin', 'position' => 'CEO'],
            ['username' => 'marketing', 'name' => 'Marketing Manager', 'role' => 'admin', 'position' => 'Marketing Manager'],
            ['username' => 'operations', 'name' => 'Operations Manager', 'role' => 'admin', 'position' => 'Operations Manager'],

            // Counter staff
            ['username' => 'cashier1', 'name' => 'Cashier 1', 'role' => 'cashier', 'position' => null],
            ['username' => 'cashier2', 'name' => 'Cashier 2', 'role' => 'cashier', 'position' => null],
        ];

        foreach ($accounts as $account) {
            if (User::where('username', $account['username'])->exists()) {
                continue;
            }

            $user = new User();
            $user->forceFill($account + [
                'password' => $password,
                'is_active' => true,
            ])->save();
        }
    }
}
