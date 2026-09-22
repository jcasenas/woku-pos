<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Topping;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ToppingIngredientSeeder extends Seeder
{
    public function run(): void
    {
        $recipes = [
            'Siomai' => ['Siomai' => 3],   // 3 pieces per order
            'Lumpia' => ['Lumpia' => 2],   // 2 pieces per order
            'Egg' => ['Egg' => 1],         // 1 piece per order
        ];

        foreach ($recipes as $toppingName => $ingredients) {
            $topping = Topping::where('topping_name', $toppingName)->first();

            if (! $topping) {
                continue;
            }

            foreach ($ingredients as $ingredientName => $portion) {
                $ingredient = Ingredient::where('ingredient_name', $ingredientName)->first();

                if (! $ingredient) {
                    continue;
                }

                // Uses the query builder directly (not an Eloquent relation) so this
                // seeder works even if Topping::ingredients() isn't defined yet.
                DB::table('topping_ingredients')->updateOrInsert(
                    [
                        'topping_id' => $topping->topping_id,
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