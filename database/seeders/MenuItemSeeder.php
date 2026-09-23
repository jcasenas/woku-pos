<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    /**
     * Real menu from the storefront boards.
     *
     * Removed vs. old seeder: Pork Woku, Mixed Woku (not on the board).
     * Removed `price_with_toppings` — confirmed decorative; POS pricing
     * is per-topping (see ToppingSeeder).
     *
     * is_active flags on fruit sodas match the current menu board: Orange
     * and Blueberry are active; the rest are temporarily disabled. Admin
     * UI can toggle these without re-seeding.
     */
    public function run(): void
    {
        $menuItems = [
            // ----------------------------------------------------------
            // Woku Fans — all take toppings
            // ----------------------------------------------------------
            ['menu_name' => 'Chicken Woku Fan',        'category' => 'woku_fan', 'base_price' => 89, 'has_toppings' => true,  'is_active' => true],
            ['menu_name' => 'Beef Woku Fan',           'category' => 'woku_fan', 'base_price' => 99, 'has_toppings' => true,  'is_active' => true],
            ['menu_name' => 'Ham Woku Fan',            'category' => 'woku_fan', 'base_price' => 89, 'has_toppings' => true,  'is_active' => true],
            ['menu_name' => 'Nasi Goreng Ikan Bilis',  'category' => 'woku_fan', 'base_price' => 89, 'has_toppings' => true,  'is_active' => true],
            ['menu_name' => 'Egg Fried Rice',          'category' => 'woku_fan', 'base_price' => 79, 'has_toppings' => true,  'is_active' => true],

            // ----------------------------------------------------------
            // Fruit Sodas — ₱50, no toppings
            // is_active per current menu board (only Orange + Blueberry on)
            // ----------------------------------------------------------
            ['menu_name' => 'Lychee Soda',       'category' => 'fruit_soda', 'base_price' => 50, 'has_toppings' => false, 'is_active' => false],
            ['menu_name' => 'Honey Peach Soda',  'category' => 'fruit_soda', 'base_price' => 50, 'has_toppings' => false, 'is_active' => false],
            ['menu_name' => 'Green Apple Soda',  'category' => 'fruit_soda', 'base_price' => 50, 'has_toppings' => false, 'is_active' => false],
            ['menu_name' => 'Orange Soda',       'category' => 'fruit_soda', 'base_price' => 50, 'has_toppings' => false, 'is_active' => true],
            ['menu_name' => 'Blueberry Soda',    'category' => 'fruit_soda', 'base_price' => 50, 'has_toppings' => false, 'is_active' => true],
            ['menu_name' => 'Mango Soda',        'category' => 'fruit_soda', 'base_price' => 50, 'has_toppings' => false, 'is_active' => false],

            // ----------------------------------------------------------
            // Canned Drinks — ₱50, no toppings
            // ----------------------------------------------------------
            ['menu_name' => 'Canned Coke',    'category' => 'canned_drink', 'base_price' => 50, 'has_toppings' => false, 'is_active' => true],
            ['menu_name' => 'Canned Sprite',  'category' => 'canned_drink', 'base_price' => 50, 'has_toppings' => false, 'is_active' => true],
            ['menu_name' => 'Canned Pepsi',   'category' => 'canned_drink', 'base_price' => 50, 'has_toppings' => false, 'is_active' => true],
            ['menu_name' => 'Canned Royal',   'category' => 'canned_drink', 'base_price' => 50, 'has_toppings' => false, 'is_active' => true],
        ];

        foreach ($menuItems as $item) {
            MenuItem::updateOrCreate(
                ['menu_name' => $item['menu_name']],
                $item
            );
        }
    }
}