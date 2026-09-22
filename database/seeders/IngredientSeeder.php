<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            // Raw ingredients — proteins, base, and canned drinks (tracked as stock too)
            ['ingredient_name' => 'Rice', 'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 5, 'current_stock' => 25],
            ['ingredient_name' => 'Chicken', 'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 3, 'current_stock' => 15],
            ['ingredient_name' => 'Pork', 'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 3, 'current_stock' => 12],
            ['ingredient_name' => 'Beef', 'category' => 'raw', 'unit' => 'kg', 'stock_threshold' => 2, 'current_stock' => 8],
            ['ingredient_name' => 'Siomai', 'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],
            ['ingredient_name' => 'Lumpia', 'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],
            ['ingredient_name' => 'Egg', 'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Canned Coke', 'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Sprite', 'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 48],
            ['ingredient_name' => 'Canned Royal', 'category' => 'raw', 'unit' => 'pc', 'stock_threshold' => 12, 'current_stock' => 36],

            // Condiments — cooking oil and customer-preference condiments (never auto-decremented)
            ['ingredient_name' => 'Cooking Oil', 'category' => 'condiments', 'unit' => 'l', 'stock_threshold' => 2, 'current_stock' => 10],
            ['ingredient_name' => 'Soy Sauce', 'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 3000],
            ['ingredient_name' => 'Calamansi', 'category' => 'condiments', 'unit' => 'pc', 'stock_threshold' => 20, 'current_stock' => 100],
            ['ingredient_name' => 'Sweet Chili Sauce', 'category' => 'condiments', 'unit' => 'ml', 'stock_threshold' => 500, 'current_stock' => 2000],

            // Disposables — packaging
            ['ingredient_name' => 'Plastic Cup (16oz)', 'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 300],
            ['ingredient_name' => 'Cup Lid', 'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 300],
            ['ingredient_name' => 'Plastic Spoon', 'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 50, 'current_stock' => 250],
            ['ingredient_name' => 'Paper Bag', 'category' => 'disposables', 'unit' => 'pc', 'stock_threshold' => 30, 'current_stock' => 150],
        ];

        foreach ($ingredients as $ingredient) {
            Ingredient::firstOrCreate(
                ['ingredient_name' => $ingredient['ingredient_name']],
                array_merge($ingredient, ['is_active' => true])
            );
        }
    }
}