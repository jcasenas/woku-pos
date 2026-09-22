<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $menuItems = [
            // Woku Fan (rice bowls) — take toppings
            ['menu_name' => 'Chicken Woku', 'category' => 'woku_fan', 'base_price' => 89, 'price_with_toppings' => 109, 'has_toppings' => true],
            ['menu_name' => 'Pork Woku', 'category' => 'woku_fan', 'base_price' => 89, 'price_with_toppings' => 109, 'has_toppings' => true],
            ['menu_name' => 'Beef Woku', 'category' => 'woku_fan', 'base_price' => 99, 'price_with_toppings' => 119, 'has_toppings' => true],
            ['menu_name' => 'Mixed Woku', 'category' => 'woku_fan', 'base_price' => 109, 'price_with_toppings' => 129, 'has_toppings' => true],

            // Fruit Soda — no toppings
            ['menu_name' => 'Blue Lemonade', 'category' => 'fruit_soda', 'base_price' => 49, 'price_with_toppings' => null, 'has_toppings' => false],
            ['menu_name' => 'Strawberry Soda', 'category' => 'fruit_soda', 'base_price' => 49, 'price_with_toppings' => null, 'has_toppings' => false],
            ['menu_name' => 'Green Apple Soda', 'category' => 'fruit_soda', 'base_price' => 49, 'price_with_toppings' => null, 'has_toppings' => false],

            // Canned Drink — 1:1 with a stocked ingredient, no toppings
            ['menu_name' => 'Canned Coke', 'category' => 'canned_drink', 'base_price' => 35, 'price_with_toppings' => null, 'has_toppings' => false],
            ['menu_name' => 'Canned Sprite', 'category' => 'canned_drink', 'base_price' => 35, 'price_with_toppings' => null, 'has_toppings' => false],
            ['menu_name' => 'Canned Royal', 'category' => 'canned_drink', 'base_price' => 35, 'price_with_toppings' => null, 'has_toppings' => false],
        ];

        foreach ($menuItems as $item) {
            MenuItem::firstOrCreate(
                ['menu_name' => $item['menu_name']],
                array_merge($item, ['is_active' => true])
            );
        }
    }
}