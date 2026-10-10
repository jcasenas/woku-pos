<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            IngredientSeeder::class,
            MenuItemSeeder::class,
            ToppingSeeder::class,
            MenuItemIngredientSeeder::class,
            ToppingIngredientSeeder::class,
            TestStockSeeder::class,
        ]);

        if (app()->environment('production')) {
            $this->call([
                CloudDeviceSeeder::class,
            ]);
        }
    }
}