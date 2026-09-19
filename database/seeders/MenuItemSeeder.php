<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $menuItems = [
            ['name' => 'Chicken Woku Fan', 'category' => 'woku_fan', 'base_price' => 89, 'price_with_toppings' => 119, 'has_toppings' => true],
            ['name' => 'Beef Woku Fan', 'category' => 'woku_fan', 'base_price' => 99, 'price_with_toppings' => 129, 'has_toppings' => true],
            ['name' => 'Ham Woku Fan', 'category' => 'woku_fan', 'base_price' => 89, 'price_with_toppings' => 119, 'has_toppings' => true],
            ['name' => 'Nasi Goreng Ikan Bilis', 'category' => 'woku_fan', 'base_price' => 89, 'price_with_toppings' => 119, 'has_toppings' => true],
            ['name' => 'Egg Fried Rice', 'category' => 'woku_fan', 'base_price' => 79, 'price_with_toppings' => 109, 'has_toppings' => true],

            // Only Orange and Blueberry are active for sale; the rest are seeded inactive
            ['name' => 'Orange Fruit Soda', 'category' => 'fruit_soda', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false, 'is_active' => true],
            ['name' => 'Blueberry Fruit Soda', 'category' => 'fruit_soda', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false, 'is_active' => true],
            ['name' => 'Lychee Fruit Soda', 'category' => 'fruit_soda', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false, 'is_active' => false],
            ['name' => 'Honey Peach Fruit Soda', 'category' => 'fruit_soda', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false, 'is_active' => false],
            ['name' => 'Green Apple Fruit Soda', 'category' => 'fruit_soda', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false, 'is_active' => false],
            ['name' => 'Mango Fruit Soda', 'category' => 'fruit_soda', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false, 'is_active' => false],

            ['name' => 'Coke', 'category' => 'canned_drink', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false],
            ['name' => 'Sprite', 'category' => 'canned_drink', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false],
            ['name' => 'Pepsi', 'category' => 'canned_drink', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false],
            ['name' => 'Royal', 'category' => 'canned_drink', 'base_price' => 50, 'price_with_toppings' => null, 'has_toppings' => false],
        ];

        foreach ($menuItems as $item) {
            MenuItem::create(array_merge(['is_active' => true], $item));
        }
    }
}
