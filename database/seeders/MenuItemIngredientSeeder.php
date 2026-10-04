<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuItemIngredientSeeder extends Seeder
{
    public function run(): void
    {
        // Shared base recipe for every Woku Fan
        $baseRecipe = [
            'Rice'               => 0.25,   // 250 g
            'Garlic'             => 0.6,    // 0.6 pc
            'Carrots'            => 0.4,    // 0.4 tbsp
            'Spring Onion'       => 0.4,    // 0.4 tbsp
            'Cabbage'            => 0.4,    // 0.4 tbsp
            'Black Pepper'       => 0.4,    // 0.4 tbsp
            'Vetsin'             => 0.2,    // 0.2 tbsp
            'White Pepper'       => 0.2,    // 0.2 tbsp
            'Salt'               => 0.2,    // 0.2 tbsp (omitted for Nasi Goreng)
            'Chicken Seasoning'  => 0.4,    // 0.4 tsp
            'Egg'                => 0.6,    // 0.6 pc mixed into rice
            'Cooking Oil'        => 10,     // 10 ml per cup (single serving)
        ];

        // Packaging consumed with every rice dish: the container it goes
        // in (Food Cup) and the utensil handed over with it (Spork).
        $disposables = [
            'Food Cup' => 1,
            'Spork'    => 1,
        ];

        // Per-item protein
        $proteins = [
            'Chicken Woku Fan'       => ['Chicken'      => 0.04],  // 40 g ⚠ derived (range 30-50)
            'Beef Woku Fan'          => ['Beef'         => 0.04],  // 40 g ⚠ derived (range 30-50)
            'Ham Woku Fan'           => ['Ham'          => 20],    // 20 pc
            'Nasi Goreng Ikan Bilis' => ['Salted Fish'  => 1],     // 1 tbsp
            'Egg Fried Rice'         => ['Egg'          => 2],     // 2 pc
        ];

        foreach ($proteins as $menuName => $proteinRow) {
            $menuItem = MenuItem::where('menu_name', $menuName)->first();
            if (! $menuItem) {
                continue;
            }

            // Merge base recipe with protein and disposables
            $fullRecipe = $baseRecipe;

            // Nasi Goreng Ikan Bilis has no salt (report §7)
            if ($menuName === 'Nasi Goreng Ikan Bilis') {
                unset($fullRecipe['Salt']);
            }

            // Egg Fried Rice: the base already has 0.6 egg; the 2-egg protein
            // value here is a SEPARATE line and would collide on the unique
            // (menu_item_id, ingredient_id) key. Combine them into one row.
            if ($menuName === 'Egg Fried Rice') {
                $fullRecipe['Egg'] = 0.6 + 2;   // 2.6 pc total
            } else {
                foreach ($proteinRow as $ingredientName => $portion) {
                    $fullRecipe[$ingredientName] = $portion;
                }
            }

            $fullRecipe = array_merge($fullRecipe, $disposables);

            foreach ($fullRecipe as $ingredientName => $portion) {
                $ingredient = Ingredient::where('ingredient_name', $ingredientName)->first();
                if (! $ingredient) {
                    continue;
                }

                DB::table('menu_item_ingredients')->updateOrInsert(
                    [
                        'menu_item_id' => $menuItem->menu_item_id,
                        'ingredient_id' => $ingredient->ingredient_id,
                    ],
                    ['estimate_portion' => $portion]
                );
            }
        }

        // ----------------------------------------------------------
        // Fruit sodas — 1:1 with their syrup, served in a Plastic Cup.
        // No spork, no food cup.
        // ----------------------------------------------------------
        $sodas = [
            'Lychee Soda'      => 'Lychee Syrup',
            'Honey Peach Soda' => 'Honey Peach Syrup',
            'Green Apple Soda' => 'Green Apple Syrup',
            'Orange Soda'      => 'Orange Syrup',
            'Blueberry Soda'   => 'Blueberry Syrup',
            'Mango Soda'       => 'Mango Syrup',
        ];

        foreach ($sodas as $menuName => $syrupName) {
            $menuItem = MenuItem::where('menu_name', $menuName)->first();
            $syrup    = Ingredient::where('ingredient_name', $syrupName)->first();
            $cup      = Ingredient::where('ingredient_name', 'Plastic Cup')->first();

            if (! $menuItem) {
                continue;
            }

            $rows = [];
            if ($syrup) $rows[$syrup->ingredient_id] = 1;   // 1 tbsp syrup per cup
            if ($cup)   $rows[$cup->ingredient_id]   = 1;

            foreach ($rows as $ingredientId => $portion) {
                DB::table('menu_item_ingredients')->updateOrInsert(
                    [
                        'menu_item_id'  => $menuItem->menu_item_id,
                        'ingredient_id' => $ingredientId,
                    ],
                    ['estimate_portion' => $portion]
                );
            }
        }

        // ----------------------------------------------------------
        // Canned drinks — 1:1 with their own ingredient. Served as the
        // can. No cup, no spork, no transfer.
        // ----------------------------------------------------------
        $canned = [
            'Canned Coke'   => 'Canned Coke',
            'Canned Sprite' => 'Canned Sprite',
            'Canned Pepsi'  => 'Canned Pepsi',
            'Canned Royal'  => 'Canned Royal',
        ];

        foreach ($canned as $menuName => $ingredientName) {
            $menuItem   = MenuItem::where('menu_name', $menuName)->first();
            $ingredient = Ingredient::where('ingredient_name', $ingredientName)->first();

            if (! $menuItem || ! $ingredient) {
                continue;
            }

            DB::table('menu_item_ingredients')->updateOrInsert(
                [
                    'menu_item_id'  => $menuItem->menu_item_id,
                    'ingredient_id' => $ingredient->ingredient_id,
                ],
                ['estimate_portion' => 1]
            );
        }
    }
}