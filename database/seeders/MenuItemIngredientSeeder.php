<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuItemIngredientSeeder extends Seeder
{
    /**
     * Base recipe for auto-decrement, sourced from the Proportioning
     * Report §7. All values are in the linked ingredient's own unit.
     *
     * Report values in grams (250 g, 40 g, 25 g) are stored as decimal
     * kg (0.25, 0.04, 0.025) because Rice / Chicken / Beef / Cooking Oil
     * are seeded with unit = 'kg'.
     *
     * Cooking oil, soy sauce, calamansi, sweet chili, vinegar are bulk
     * condiments and intentionally NOT linked here (report §6.4). The
     * only exception is cooking oil, which the report gives a per-cup
     * figure for — included below.
     *
     * Nasi Goreng Ikan Bilis omits Salt (report §7, "skip for Nasi Goreng").
     */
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
            'Cooking Oil'        => 0.025,  // 25 g — derived estimate ⚠
        ];

        // Disposables included in every cup
        $disposables = [
            'Plastic Cup (16oz)' => 1,
            'Cup Lid'            => 1,
            'Plastic Spoon'      => 1,
            'Paper Bag'          => 1,   // 1 packaging per order
        ];

        // Per-item protein
        $proteins = [
            'Chicken Woku Fan'       => ['Chicken'      => 0.04],  // 40 g ⚠ derived (range 30-50)
            'Beef Woku Fan'          => ['Beef'         => 0.04],  // 40 g ⚠ derived (range 30-50)
            'Ham Woku Fan'           => ['Ham'          => 20],    // 20 pc
            'Nasi Goreng Ikan Bilis' => ['Salted Fish'  => 1],     // 1 tbsp
            'Egg Fried Rice'         => ['Egg'          => 2],     // 2 pc ⚠ pending confirmation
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
        // Fruit sodas — 1:1 with their syrup, plus cup + lid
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
            $cup      = Ingredient::where('ingredient_name', 'Plastic Cup (16oz)')->first();
            $lid      = Ingredient::where('ingredient_name', 'Cup Lid')->first();

            if (! $menuItem) {
                continue;
            }

            $rows = [];
            if ($syrup) $rows[$syrup->ingredient_id] = 1;   // 1 tbsp syrup per 52oz cup
            if ($cup)   $rows[$cup->ingredient_id]   = 1;
            if ($lid)   $rows[$lid->ingredient_id]   = 1;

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
        // Canned drinks — 1:1 with their own ingredient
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