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
     * Factor rule: "one [stock_unit] = N [recipe unit]."
     *
     *   - When the shelf item is a container (a pack of ham, a bundle of
     *     spring onion), N is a whole number: 1 pack = 10 pc.
     *   - When the recipe unit is a volume (tbsp, tsp) and the shelf item
     *     is a weight (g), N is the per-gram volume — 1 g of Black Pepper
     *     ≈ 0.142857 tbsp. Those factors are decimal(14,6) in the schema.
     *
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
            ['ingredient_name' => 'Cooking Oil',  'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 1000, 'current_stock' => 1000],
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

            // Dry spices counted by weight in grams; the factor is 1 g
            // expressed in the recipe unit (tbsp or tsp). So a factor of
            // 0.142857 means "1 g = 0.142857 tbsp".
            //
            // True-to-math weights (per the proportioning report):
            //   Black Pepper      ≈ 7 g  per tbsp  → 1/7  = 0.142857
            //   Vetsin            ≈ 10 g per tbsp  → 1/10 = 0.100000
            //   White Pepper      ≈ 7 g  per tbsp  → 1/7  = 0.142857
            //   Salt              ≈ 18 g per tbsp  → 1/18 = 0.055556
            //   Chicken Seasoning ≈ 4 g  per tsp   → 1/4  = 0.250000
            ['ingredient_name' => 'Black Pepper',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 40, 'current_stock' => 200,
                'stock_unit' => 'g', 'stock_unit_factor' => 0.142857],
            ['ingredient_name' => 'Vetsin',             'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'g', 'stock_unit_factor' => 0.100000],
            ['ingredient_name' => 'White Pepper',       'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'g', 'stock_unit_factor' => 0.142857],
            ['ingredient_name' => 'Salt',               'category' => 'condiments', 'unit' => 'tbsp', 'stock_threshold' => 20, 'current_stock' => 100,
                'stock_unit' => 'g', 'stock_unit_factor' => 0.055556],
            ['ingredient_name' => 'Chicken Seasoning',  'category' => 'condiments', 'unit' => 'tsp',  'stock_threshold' => 40, 'current_stock' => 200,
                'stock_unit' => 'g', 'stock_unit_factor' => 0.250000],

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
            ['ingredient_name' => 'Lumpia Shanghai',  'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],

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
            // Canned drinks — 1:1 with canned drink menu items.
            // Category is 'beverages' so low-stock / out-of-stock views
            // can tell them apart from raw ingredients without matching
            // on ingredient_name.
            // ----------------------------------------------------------
            ['ingredient_name' => 'Canned Coke',    'category' => 'beverages', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Sprite',  'category' => 'beverages', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Pepsi',   'category' => 'beverages', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Royal',   'category' => 'beverages', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 36],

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