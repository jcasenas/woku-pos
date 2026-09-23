<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Topping;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ToppingIngredientSeeder extends Seeder
{
    /**
     * Per-topping ingredient usage, from the Proportioning Report §4:
     *   Siomai = 4 pc, Lumpia = 5 pc, Egg = 1 pc.
     */
    public function run(): void
    {
        $recipes = [
            'Siomai' => ['Siomai' => 4],
            'Lumpia' => ['Lumpia' => 5],
            'Egg'    => ['Egg'    => 1],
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

                DB::table('topping_ingredients')->updateOrInsert(
                    [
                        'topping_id'    => $topping->topping_id,
                        'ingredient_id' => $ingredient->ingredient_id,
                    ],
                    ['estimate_portion' => $portion]
                );
            }
        }
    }
}