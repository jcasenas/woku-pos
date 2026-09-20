<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Order matters: ingredients/menu items/toppings must exist
        // before the recipe pivots that reference them.
        $this->call([
            UserSeeder::class,
            IngredientSeeder::class,
            MenuItemSeeder::class,
            ToppingSeeder::class,
            MenuItemIngredientSeeder::class,
            ToppingIngredientSeeder::class,
        ]);
    }
}
