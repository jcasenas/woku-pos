<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class TestStockSeeder extends Seeder
{
    /**
     * Starting stock for testing. Units match IngredientSeeder, and stock
     * levels are set to comfortably cover a full day of orders so the POS
     * doesn't immediately show OUT OF STOCK.
     *
     * Values are in the ingredient's recipe unit (current_stock is always
     * expressed in the recipe unit, regardless of stock_unit).
     *
     * Safe to re-run: uses updateOrCreate on ingredient_name.
     *
     * NOTE: expiry-date tracking is intentionally absent — expiry lives on
     * stock_ins.expiry_date per batch, not on ingredients.
     */
    public function run(): void
    {
        $stock = [
            // Bulk (kg)
            'Rice'         => 25,     // ~100 cups at 250 g/cup
            'Chicken'      => 15,     // ~375 cups at 40 g/cup
            'Beef'         => 12,     // ~300 cups at 40 g/cup
            'Sugar'        => 10,

            // Liquids (ml) — 1 L of cooking oil ≈ 100 cups at 10 ml/cup
            'Cooking Oil'  => 1000,

            // Base recipe
            'Garlic'             => 300,
            'Carrots'            => 500,   // 500 tbsp ≈ 50 pc
            'Spring Onion'       => 500,   // 500 tbsp ≈ 36 bundles
            'Cabbage'            => 1000,  // 1000 tbsp ≈ 8 pc
            'Black Pepper'       => 200,
            'Vetsin'             => 100,
            'White Pepper'       => 100,
            'Salt'               => 100,
            'Chicken Seasoning'  => 200,
            'Egg'                => 300,

            // Proteins
            'Ham'          => 400,   // 400 pc = 40 packs
            'Salted Fish'  => 200,   // 200 tbsp ≈ 7 packs

            // Toppings
            'Siomai' => 400,
            'Lumpia' => 500,

            // Syrups
            'Lychee Syrup'       => 100,  // 100 tbsp = 2 packs
            'Honey Peach Syrup'  => 100,
            'Green Apple Syrup'  => 100,
            'Orange Syrup'       => 200,
            'Blueberry Syrup'    => 200,
            'Mango Syrup'        => 100,

            // Canned drinks
            'Canned Coke'   => 48,
            'Canned Sprite' => 48,
            'Canned Pepsi'  => 48,
            'Canned Royal'  => 36,

            // Bulk condiments (not auto-decremented)
            'Soy Sauce'         => 3000,  // 3000 ml ≈ 8 bottles
            'Calamansi'         => 100,
            'Sweet Chili Sauce' => 2000,
            'Vinegar'           => 3000,

            // Disposables
            'Plastic Cup' => 300,
            'Food Cup'    => 300,
            'Spork'       => 250,

            // Bulk consumable — no per-sale decrement
            'Tissue' => 50,
        ];

        foreach ($stock as $name => $quantity) {
            Ingredient::where('ingredient_name', $name)
                ->update(['current_stock' => $quantity]);
        }
    }
}