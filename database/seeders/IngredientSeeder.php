<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            // BASE — used by menu_item_ingredients
            ['name' => 'Rice', 'category' => 'raw', 'unit' => 'g'],
            ['name' => 'Garlic', 'category' => 'raw', 'unit' => 'pc'],
            ['name' => 'Carrots', 'category' => 'raw', 'unit' => 'tbsp'],
            ['name' => 'Spring Onion', 'category' => 'raw', 'unit' => 'tbsp'],
            ['name' => 'Cabbage', 'category' => 'raw', 'unit' => 'tbsp'],
            ['name' => 'Black Pepper', 'category' => 'condiment', 'unit' => 'tbsp'],
            ['name' => 'Vetsin', 'category' => 'condiment', 'unit' => 'tbsp'],
            ['name' => 'White Pepper', 'category' => 'condiment', 'unit' => 'tbsp'],
            ['name' => 'Salt', 'category' => 'condiment', 'unit' => 'tbsp'],
            ['name' => 'Chicken Seasoning', 'category' => 'condiment', 'unit' => 'tsp'],
            // Shared by base egg-in-rice AND the Egg topping — same physical stock
            ['name' => 'Egg', 'category' => 'raw', 'unit' => 'pc'],

            // PROTEIN
            ['name' => 'Chicken', 'category' => 'raw', 'unit' => 'g'],
            ['name' => 'Beef', 'category' => 'raw', 'unit' => 'g'],
            ['name' => 'Ham', 'category' => 'raw', 'unit' => 'pc'],
            ['name' => 'Salted Fish', 'category' => 'raw', 'unit' => 'tbsp'],

            // TOPPINGS
            ['name' => 'Siomai', 'category' => 'raw', 'unit' => 'pc'],
            ['name' => 'Lumpia', 'category' => 'raw', 'unit' => 'pc'],

            // FRUIT SODA
            ['name' => 'Orange Syrup', 'category' => 'condiment', 'unit' => 'tbsp'],
            ['name' => 'Blueberry Syrup', 'category' => 'condiment', 'unit' => 'tbsp'],
            ['name' => 'Lychee Syrup', 'category' => 'condiment', 'unit' => 'tbsp', 'is_active' => false],
            ['name' => 'Honey Peach Syrup', 'category' => 'condiment', 'unit' => 'tbsp', 'is_active' => false],
            ['name' => 'Green Apple Syrup', 'category' => 'condiment', 'unit' => 'tbsp', 'is_active' => false],
            ['name' => 'Mango Syrup', 'category' => 'condiment', 'unit' => 'tbsp', 'is_active' => false],

            // OUT OF DECREMENT SCOPE — bulk stock only, not linked to any recipe pivot
            ['name' => 'Cooking Oil', 'category' => 'condiment', 'unit' => 'kg'],
            ['name' => 'Soy Sauce', 'category' => 'condiment', 'unit' => 'ml'],
            ['name' => 'Calamansi', 'category' => 'condiment', 'unit' => 'pc'],
            ['name' => 'Sweet Chili', 'category' => 'condiment', 'unit' => 'ml'],
            ['name' => 'Vinegar', 'category' => 'condiment', 'unit' => 'ml'],
            ['name' => 'Sugar', 'category' => 'condiment', 'unit' => 'kg'],

            // DISPOSABLES — flat 1-per-order decrement, handled in app logic (see OrderService)
            ['name' => 'Spork', 'category' => 'disposable', 'unit' => 'pc'],
            ['name' => 'Packaging', 'category' => 'disposable', 'unit' => 'pc'],
            ['name' => 'Tissue', 'category' => 'disposable', 'unit' => 'pack'],
        ];

        foreach ($ingredients as $ingredient) {
            Ingredient::create(array_merge([
                'quantity_on_hand' => 0,
                'min_stock_threshold' => 0,
                'cost_per_unit' => 0,
                'is_active' => true,
            ], $ingredient));
        }
    }
}
