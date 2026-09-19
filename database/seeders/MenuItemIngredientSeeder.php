<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemIngredientSeeder extends Seeder
{
    public function run(): void
    {
        // BASE — applies to every Woku Fan cup (cooking oil deliberately excluded)
        $base = [
            'Rice' => 250,
            'Garlic' => 0.6,
            'Carrots' => 0.4,
            'Spring Onion' => 0.4,
            'Cabbage' => 2,       // resolved: thinly sliced, 2 tbsp
            'Black Pepper' => 0.4,
            'Vetsin' => 0.2,
            'White Pepper' => 0.2,
            'Chicken Seasoning' => 0.4,
            'Egg' => 0.6,          // egg mixed into rice
        ];

        // Protein per menu item — Egg Fried Rice deliberately has none beyond base
        $protein = [
            'Chicken Woku Fan' => ['Chicken' => 40],
            'Beef Woku Fan' => ['Beef' => 40],
            'Ham Woku Fan' => ['Ham' => 20],
            'Nasi Goreng Ikan Bilis' => ['Salted Fish' => 1],
        ];

        $fruitSodaSyrup = [
            'Orange Fruit Soda' => ['Orange Syrup' => 1],
            'Blueberry Fruit Soda' => ['Blueberry Syrup' => 1],
            'Lychee Fruit Soda' => ['Lychee Syrup' => 1],
            'Honey Peach Fruit Soda' => ['Honey Peach Syrup' => 1],
            'Green Apple Fruit Soda' => ['Green Apple Syrup' => 1],
            'Mango Fruit Soda' => ['Mango Syrup' => 1],
        ];

        $wokuFans = MenuItem::where('category', 'woku_fan')->get();
        foreach ($wokuFans as $menuItem) {
            // Salt applies to every Woku Fan except Nasi Goreng Ikan Bilis
            $recipe = $base;
            if ($menuItem->name !== 'Nasi Goreng Ikan Bilis') {
                $recipe['Salt'] = 0.2;
            }
            if (isset($protein[$menuItem->name])) {
                $recipe = array_merge($recipe, $protein[$menuItem->name]);
            }

            foreach ($recipe as $ingredientName => $qty) {
                $ingredient = Ingredient::where('name', $ingredientName)->first();
                $menuItem->menuItemIngredients()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity_per_cup' => $qty,
                ]);
            }
        }

        foreach ($fruitSodaSyrup as $menuItemName => $recipe) {
            $menuItem = MenuItem::where('name', $menuItemName)->first();
            foreach ($recipe as $ingredientName => $qty) {
                $ingredient = Ingredient::where('name', $ingredientName)->first();
                $menuItem->menuItemIngredients()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity_per_cup' => $qty,
                ]);
            }
        }
    }
}
