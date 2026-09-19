<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Topping;
use Illuminate\Database\Seeder;

class ToppingIngredientSeeder extends Seeder
{
    public function run(): void
    {
        $recipes = [
            'Siomai' => ['Siomai' => 4],
            'Lumpia' => ['Lumpia' => 5],
            'Egg' => ['Egg' => 1],
        ];

        foreach ($recipes as $toppingName => $ingredients) {
            $topping = Topping::where('name', $toppingName)->first();
            foreach ($ingredients as $ingredientName => $qty) {
                $ingredient = Ingredient::where('name', $ingredientName)->first();
                $topping->toppingIngredients()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity_per_serving' => $qty,
                ]);
            }
        }
    }
}
