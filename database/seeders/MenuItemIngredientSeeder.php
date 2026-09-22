<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuItemIngredientSeeder extends Seeder
{
    /**
     * Base-recipe portions used to auto-decrement stock when an order is placed.
     * Cooking oil and customer-preference condiments (soy sauce, calamansi,
     * sweet chili) are intentionally left out, per the proportioning report.
     */
    public function run(): void
    {
        $recipes = [
            'Chicken Woku' => [
                'Rice' => 0.2,               // kg
                'Chicken' => 0.15,           // kg
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
                'Plastic Spoon' => 1,
            ],
            'Pork Woku' => [
                'Rice' => 0.2,
                'Pork' => 0.15,
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
                'Plastic Spoon' => 1,
            ],
            'Beef Woku' => [
                'Rice' => 0.2,
                'Beef' => 0.15,
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
                'Plastic Spoon' => 1,
            ],
            'Mixed Woku' => [
                'Rice' => 0.25,
                'Chicken' => 0.08,
                'Pork' => 0.08,
                'Beef' => 0.08,
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
                'Plastic Spoon' => 1,
            ],
            'Blue Lemonade' => [
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
            ],
            'Strawberry Soda' => [
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
            ],
            'Green Apple Soda' => [
                'Plastic Cup (16oz)' => 1,
                'Cup Lid' => 1,
            ],
            // Canned drinks: 1:1 with their own stocked ingredient
            'Canned Coke' => [
                'Canned Coke' => 1,
            ],
            'Canned Sprite' => [
                'Canned Sprite' => 1,
            ],
            'Canned Royal' => [
                'Canned Royal' => 1,
            ],
        ];

        foreach ($recipes as $menuName => $ingredients) {
            $menuItem = MenuItem::where('menu_name', $menuName)->first();

            if (! $menuItem) {
                continue;
            }

            foreach ($ingredients as $ingredientName => $portion) {
                $ingredient = Ingredient::where('ingredient_name', $ingredientName)->first();

                if (! $ingredient) {
                    continue;
                }

                // Uses the query builder directly (not an Eloquent relation) so this
                // seeder works even if MenuItem::ingredients() isn't defined yet.
                DB::table('menu_item_ingredients')->updateOrInsert(
                    [
                        'menu_item_id' => $menuItem->menu_item_id,
                        'ingredient_id' => $ingredient->ingredient_id,
                    ],
                    [
                        'estimate_portion' => $portion,
                    ]
                );
            }
        }
    }
}