<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    /**
     * Full ingredient list matching the menu board and the proportioning
     * report. `unit` is the ingredient's canonical stock unit — the same
     * unit used by menu_item_ingredients.estimate_portion and
     * inventory_transactions.quantity.
     *
     * Bulk items (Rice, Chicken, Beef, Cooking Oil) are stored in kg. The
     * report expresses them in grams (250 g, 40 g, 25 g); the seeder divides
     * by 1000 to store the same physical amount in the ingredient's unit.
     */
    public function run(): void
    {
        $ingredients = [
            // ----------------------------------------------------------
            // Bulk (kg) — report §7, converted from grams
            // ----------------------------------------------------------
            ['ingredient_name' => 'Rice',         'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 5,     'current_stock' => 25],
            ['ingredient_name' => 'Chicken',      'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 3,     'current_stock' => 15],
            ['ingredient_name' => 'Beef',         'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 3,     'current_stock' => 12],
            ['ingredient_name' => 'Cooking Oil',  'category' => 'condiments', 'unit' => 'kg', 'stock_threshold' => 2, 'current_stock' => 10],
            ['ingredient_name' => 'Sugar',        'category' => 'condiments', 'unit' => 'kg', 'stock_threshold' => 2, 'current_stock' => 10],

            // ----------------------------------------------------------
            // Base recipe — countable / spoonable
            // ----------------------------------------------------------
            ['ingredient_name' => 'Garlic',             'category' => 'raw', 'unit' => 'pc',   'stock_threshold' => 60,  'current_stock' => 300],
            ['ingredient_name' => 'Carrots',            'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 100, 'current_stock' => 500],
            ['ingredient_name' => 'Spring Onion',       'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 100, 'current_stock' => 500],
            ['ingredient_name' => 'Cabbage',            'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 200, 'current_stock' => 1000],
            ['ingredient_name' => 'Black Pepper',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200],
            ['ingredient_name' => 'Vetsin',             'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'White Pepper',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Salt',               'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Chicken Seasoning',  'category' => 'condiments', 'unit' => 'tsp',  'stock_threshold' => 40, 'current_stock' => 200],
            ['ingredient_name' => 'Egg',                'category' => 'raw', 'unit' => 'pc',   'stock_threshold' => 20,  'current_stock' => 100],

            // ----------------------------------------------------------
            // Proteins (non-bulk)
            // ----------------------------------------------------------
            ['ingredient_name' => 'Ham',          'category' => 'raw', 'unit' => 'pc',   'stock_threshold' => 100, 'current_stock' => 400],
            ['ingredient_name' => 'Salted Fish',  'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 40,  'current_stock' => 200],

            // ----------------------------------------------------------
            // Toppings ingredients
            // ----------------------------------------------------------
            ['ingredient_name' => 'Siomai',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],
            ['ingredient_name' => 'Lumpia',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],

            // ----------------------------------------------------------
            // Fruit soda syrups — 1:1 with soda menu items
            // ----------------------------------------------------------
            ['ingredient_name' => 'Lychee Syrup',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Honey Peach Syrup',  'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Green Apple Syrup',  'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Orange Syrup',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200],
            ['ingredient_name' => 'Blueberry Syrup',    'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200],
            ['ingredient_name' => 'Mango Syrup',        'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100],

            // ----------------------------------------------------------
            // Canned drinks — 1:1 with canned drink menu items
            // ----------------------------------------------------------
            ['ingredient_name' => 'Canned Coke',    'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Sprite',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Pepsi',   'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Royal',   'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 36],

            // ----------------------------------------------------------
            // Bulk condiments — customer-added, NEVER auto-decremented
            // (report §6.4)
            // ----------------------------------------------------------
            ['ingredient_name' => 'Soy Sauce',         'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 3000],
            ['ingredient_name' => 'Calamansi',         'category' => 'condiments', 'unit' => 'pc', 'stock_threshold' => 20,  'current_stock' => 100],
            ['ingredient_name' => 'Sweet Chili Sauce', 'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 2000],
            ['ingredient_name' => 'Vinegar',           'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 3000],

            // ----------------------------------------------------------
            // Disposables (per order)
            // ----------------------------------------------------------
            ['ingredient_name' => 'Plastic Cup (16oz)', 'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 300],
            ['ingredient_name' => 'Cup Lid',            'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 300],
            ['ingredient_name' => 'Plastic Spoon',      'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 250],
            ['ingredient_name' => 'Paper Bag',          'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],

            // ----------------------------------------------------------
            // Bulk consumable — NOT decremented per sale. Low-stock alert only.
            // (report §6.7)
            // ----------------------------------------------------------
            ['ingredient_name' => 'Tissue', 'category' => 'disposables', 'unit' => 'pack', 'stock_threshold' => 10, 'current_stock' => 50],
        ];

        foreach ($ingredients as $ingredient) {
            Ingredient::updateOrCreate(
                ['ingredient_name' => $ingredient['ingredient_name']],
                array_merge($ingredient, ['is_active' => true])
            );
        }
    }
}