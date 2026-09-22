<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,               // Admins + cashiers for login testing
            IngredientSeeder::class,         // Must come before anything that references ingredients
            MenuItemSeeder::class,
            ToppingSeeder::class,
            MenuItemIngredientSeeder::class, // Needs menu items + ingredients to exist first
            ToppingIngredientSeeder::class,  // Needs toppings + ingredients to exist first
            // TestStockSeeder::class,       // Uncomment if you want sample stock_ins/orders too
        ]);
    }
}