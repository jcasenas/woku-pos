<?php

namespace Tests\Concerns;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Small helpers that build just the records a test needs.
 * forceCreate() skips $fillable, so this works whatever the models allow.
 */
trait MakesTestData
{
    protected function makeUser(string $role = 'cashier'): User
    {
        return User::forceCreate([
            'name'      => 'Test '.ucfirst($role),
            'username'  => $role.'_'.uniqid(),
            'password'  => 'password123',
            'role'      => $role,
            'is_active' => true,
        ]);
    }

    protected function makeIngredient(float $stock, array $overrides = []): Ingredient
    {
        return Ingredient::forceCreate(array_merge([
            'ingredient_name'   => 'Test Ingredient',
            'category'          => 'raw',
            'unit'              => 'pc',
            'stock_unit'        => null,
            'stock_unit_factor' => 1,
            'stock_threshold'   => 0,
            'current_stock'     => $stock,
            'is_active'         => true,
        ], $overrides));
    }

    /** A menu item whose recipe is one ingredient at $portion per cup. */
    protected function makeMenuItem(float $price, Ingredient $ingredient, float $portion = 1): MenuItem
    {
        $item = MenuItem::forceCreate([
            'menu_name'    => 'Test Woku Fan',
            'category'     => 'woku_fan',
            'base_price'   => $price,
            'has_toppings' => false,
            'is_active'    => true,
        ]);

        DB::table('menu_item_ingredients')->insert([
            'menu_item_id'     => $item->menu_item_id,
            'ingredient_id'    => $ingredient->ingredient_id,
            'estimate_portion' => $portion,
        ]);

        return $item;
    }
}