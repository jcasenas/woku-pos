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
     * `stock_unit` / `stock_unit_factor` are optional overrides that let
     * the shelf count happen in a larger, more natural unit. When set,
     * the cashier enters a number in stock_unit and the service
     * multiplies by the factor to get the recipe unit. When null, the
     * cashier counts in the recipe unit as before.
     *
     * Factor rule: "one [stock_unit] = N [recipe unit]." Where the recipe
     * unit is a volume (tbsp/ml) and the shelf item is a weight (g/kg),
     * N is an approximation based on the ingredient's typical density.
     * The recipe math only cares about internal consistency, not physical
     * precision — a cup of cabbage doesn't care whether you called it
     * 0.4 tbsp or 6 g.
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

            // 1 medium carrot ≈ 10 tbsp shredded
            ['ingredient_name' => 'Carrots',            'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 100, 'current_stock' => 500,
                'stock_unit' => 'pc', 'stock_unit_factor' => 10],

            // 1 bundle ≈ 14 tbsp chopped
            ['ingredient_name' => 'Spring Onion',       'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 100, 'current_stock' => 500,
                'stock_unit' => 'bundle', 'stock_unit_factor' => 14],

            // 1 medium head ≈ 128 tbsp (8 cups) shredded
            ['ingredient_name' => 'Cabbage',            'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 200, 'current_stock' => 1000,
                'stock_unit' => 'pc', 'stock_unit_factor' => 128],

            // Dry spices counted by weight; factor is tbsp-per-kg, based on
            // each spice's typical density. Rough but internally consistent
            // with the recipe (which measures in tbsp).
            ['ingredient_name' => 'Black Pepper',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200,
                'stock_unit' => 'kg', 'stock_unit_factor' => 140],
            ['ingredient_name' => 'Vetsin',             'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'kg', 'stock_unit_factor' => 100],
            ['ingredient_name' => 'White Pepper',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'kg', 'stock_unit_factor' => 140],
            ['ingredient_name' => 'Salt',               'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'kg', 'stock_unit_factor' => 55],

            // 1 kg ≈ 250 tsp of seasoning powder
            ['ingredient_name' => 'Chicken Seasoning',  'category' => 'condiments', 'unit' => 'tsp',  'stock_threshold' => 40, 'current_stock' => 200,
                'stock_unit' => 'kg', 'stock_unit_factor' => 250],

            ['ingredient_name' => 'Egg',                'category' => 'raw', 'unit' => 'pc',   'stock_threshold' => 20,  'current_stock' => 100],

            // ----------------------------------------------------------
            // Proteins (non-bulk)
            // ----------------------------------------------------------

            // 1 pack of sliced ham ≈ 10 slices
            ['ingredient_name' => 'Ham',          'category' => 'raw', 'unit' => 'pc',   'stock_threshold' => 100, 'current_stock' => 400,
                'stock_unit' => 'pack', 'stock_unit_factor' => 10],

            // 1 pack ≈ 30 tbsp (adjust if your pack is larger/smaller)
            ['ingredient_name' => 'Salted Fish',  'category' => 'raw', 'unit' => 'tbsp', 'stock_threshold' => 40,  'current_stock' => 200,
                'stock_unit' => 'pack', 'stock_unit_factor' => 30],

            // ----------------------------------------------------------
            // Toppings ingredients
            // ----------------------------------------------------------
            ['ingredient_name' => 'Siomai',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],
            ['ingredient_name' => 'Lumpia',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],

            // ----------------------------------------------------------
            // Fruit soda syrups — 1:1 with soda menu items
            // 1 tbsp syrup ≈ 15 ml, so a 750 ml bottle ≈ 50 tbsp.
            // ----------------------------------------------------------
            ['ingredient_name' => 'Lychee Syrup',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'pack', 'stock_unit_factor' => 50],
            ['ingredient_name' => 'Honey Peach Syrup',  'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'pack', 'stock_unit_factor' => 50],
            ['ingredient_name' => 'Green Apple Syrup',  'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'pack', 'stock_unit_factor' => 50],
            ['ingredient_name' => 'Orange Syrup',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200,
                'stock_unit' => 'pack', 'stock_unit_factor' => 50],
            ['ingredient_name' => 'Blueberry Syrup',    'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200,
                'stock_unit' => 'pack', 'stock_unit_factor' => 50],
            ['ingredient_name' => 'Mango Syrup',        'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'pack', 'stock_unit_factor' => 50],

            // ----------------------------------------------------------
            // Canned drinks — 1:1 with canned drink menu items
            // Served as the can. No cup, no transfer.
            // ----------------------------------------------------------
            ['ingredient_name' => 'Canned Coke',    'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Sprite',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Pepsi',   'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Royal',   'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 36],

            // ----------------------------------------------------------
            // Bulk condiments — customer-added, NEVER auto-decremented
            // (report §6.4)
            // Factor = bottle size in ml. Standard PH bottle is 385 ml;
            // adjust if yours are 1 L (use 1000).
            // ----------------------------------------------------------
            ['ingredient_name' => 'Soy Sauce',         'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 3000,
                'stock_unit' => 'pack', 'stock_unit_factor' => 385],
            ['ingredient_name' => 'Calamansi',         'category' => 'condiments', 'unit' => 'pc', 'stock_threshold' => 20,  'current_stock' => 100],
            ['ingredient_name' => 'Sweet Chili Sauce', 'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 2000,
                'stock_unit' => 'pack', 'stock_unit_factor' => 385],
            ['ingredient_name' => 'Vinegar',           'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 3000,
                'stock_unit' => 'pack', 'stock_unit_factor' => 385],

            // ----------------------------------------------------------
            // Disposables (per order)
            //
            // Plastic Cup — the drink cup for Fruit Sodas. Canned drinks
            //               are served as the can; they do not use a cup.
            // Food Cup    — the container the rice dishes (Woku Fans) go in.
            // Spork       — the utensil handed out with food orders.
            // ----------------------------------------------------------
            ['ingredient_name' => 'Plastic Cup', 'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 300],
            ['ingredient_name' => 'Food Cup',    'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],
            ['ingredient_name' => 'Spork',       'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 250],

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