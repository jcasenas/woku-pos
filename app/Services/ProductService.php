<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adding products and changing their price. Past orders keep the price they
 * sold at (order_items.unit_price is its own snapshot), so a price change
 * only affects orders from now on.
 *
 * Every product needs a recipe, canned drinks included — a canned drink's
 * recipe is one ingredient (the can itself) at a quantity of 1. That
 * ingredient has to already exist (added from Inventory) before the product
 * is created here.
 */
class ProductService
{
    /**
     * @param  array{menu_name: string, category: string, base_price: numeric, has_toppings?: mixed, recipe: array<int, array{ingredient_id: mixed, quantity: mixed}>}  $data
     */
    public function create(array $data, User $admin): MenuItem
    {
        return DB::transaction(function () use ($data, $admin) {
            $item = MenuItem::create([
                'menu_name' => trim($data['menu_name']),
                'category' => $data['category'],
                'base_price' => $data['base_price'],
                'has_toppings' => filter_var($data['has_toppings'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'is_active' => true,
            ]);

            $item->ingredients()->attach($this->mergeRecipe($data['recipe']));

            AuditLog::record($admin->user_id, 'product.created', "Added product {$item->menu_name} at ₱".number_format((float) $item->base_price, 2));

            return $item;
        });
    }

    public function updatePrice(MenuItem $item, float $basePrice, User $admin): void
    {
        $old = (float) $item->base_price;

        $item->update(['base_price' => $basePrice]);

        AuditLog::record($admin->user_id, 'product.price_changed', "Changed {$item->menu_name} price from ₱".number_format($old, 2).' to ₱'.number_format($basePrice, 2));
    }

    /**
     * Blank rows are dropped and the same ingredient listed twice is added up.
     *
     * @return array<int, array{estimate_portion: float}> keyed by ingredient_id, ready for attach()
     */
    private function mergeRecipe(array $rows): array
    {
        $recipe = [];

        foreach ($rows as $row) {
            if (blank($row['ingredient_id'] ?? null) || blank($row['quantity'] ?? null)) {
                continue;
            }

            $id = (int) $row['ingredient_id'];
            $recipe[$id] = ($recipe[$id] ?? 0) + (float) $row['quantity'];
        }

        return array_map(fn ($portion) => ['estimate_portion' => $portion], $recipe);
    }
}
