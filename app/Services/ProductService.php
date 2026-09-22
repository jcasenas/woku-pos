<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;

/**
 * Adding products and changing their prices. Past orders keep the price they were
 * sold at (order_items stores its own unit_price), so a price change only
 * affects orders from now on.
 *
 * Canned drinks are no longer a special case: every menu item — including a
 * canned drink — needs a recipe row. For a canned drink that recipe is just
 * one ingredient (the can itself) at an estimate_portion of 1; that
 * ingredient has to already exist (created from the Inventory page) before
 * the product is added here.
 */
class ProductService
{
    /**
     * @param  array{menu_name: string, category: string, base_price: numeric, has_toppings?: mixed, price_with_toppings?: numeric|null, recipe?: array<int, array{ingredient_id?: mixed, quantity?: mixed}>|null}  $data
     */
    public function create(array $data, int $staffId): MenuItem
    {
        return DB::transaction(function () use ($data, $staffId) {
            $hasToppings = filter_var($data['has_toppings'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $item = MenuItem::create([
                'menu_name' => trim($data['menu_name']),
                'category' => $data['category'],
                'base_price' => $data['base_price'],
                'price_with_toppings' => $hasToppings ? $data['price_with_toppings'] : null,
                'has_toppings' => $hasToppings,
                'is_active' => true,
            ]);

            foreach ($this->mergeRecipe($data['recipe'] ?? []) as $ingredientId => $portion) {
                $item->menuItemIngredients()->create([
                    'ingredient_id' => $ingredientId,
                    'estimate_portion' => $portion,
                ]);
            }

            AuditLog::record($staffId, 'product.created', "Added product {$item->menu_name} at ₱".number_format((float) $item->base_price, 2));

            return $item;
        });
    }

    public function updatePrices(MenuItem $item, float $basePrice, ?float $priceWithToppings, int $staffId): void
    {
        $oldBase = (float) $item->base_price;
        $oldWith = $item->price_with_toppings === null ? null : (float) $item->price_with_toppings;

        $item->base_price = $basePrice;
        if ($item->has_toppings) {
            $item->price_with_toppings = $priceWithToppings;
        }
        $item->save();

        $change = '₱'.number_format($oldBase, 2).' to ₱'.number_format($basePrice, 2);
        if ($item->has_toppings && $oldWith !== $priceWithToppings) {
            $change .= ' (with toppings ₱'.number_format((float) $oldWith, 2).' to ₱'.number_format((float) $priceWithToppings, 2).')';
        }

        AuditLog::record($staffId, 'product.price_changed', "Changed {$item->menu_name} price from {$change}");
    }

    /**
     * Blank rows are dropped and the same ingredient listed twice is added up.
     *
     * @return array<int, float> ingredient_id => estimate_portion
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

        return $recipe;
    }
}
