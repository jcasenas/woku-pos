<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;

/**
 * Adding products and changing their prices. Past orders keep the price they were
 * sold at (order_items stores its own unit_price), so a price change only
 * affects orders from now on.
 */
class ProductService
{
    /**
     * @param  array{name: string, category: string, base_price: numeric, has_toppings?: mixed, price_with_toppings?: numeric|null, quantity_on_hand?: numeric|null, min_stock_threshold?: numeric|null, recipe?: array<int, array{ingredient_id?: mixed, quantity?: mixed}>|null}  $data
     */
    public function create(array $data, int $staffId): MenuItem
    {
        return DB::transaction(function () use ($data, $staffId) {
            // Canned drinks are bought ready-made: counted in cans, no recipe, no toppings
            $counted = $data['category'] === 'canned_drink';
            $hasToppings = ! $counted && filter_var($data['has_toppings'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $item = MenuItem::create([
                'name' => trim($data['name']),
                'category' => $data['category'],
                'base_price' => $data['base_price'],
                'price_with_toppings' => $hasToppings ? $data['price_with_toppings'] : null,
                'has_toppings' => $hasToppings,
                'is_active' => true,
                'quantity_on_hand' => $counted ? (int) ($data['quantity_on_hand'] ?? 0) : 0,
                'min_stock_threshold' => $counted ? (int) ($data['min_stock_threshold'] ?? 0) : 0,
            ]);

            if (! $counted) {
                foreach ($this->mergeRecipe($data['recipe'] ?? []) as $ingredientId => $quantity) {
                    $item->menuItemIngredients()->create([
                        'ingredient_id' => $ingredientId,
                        'quantity_per_cup' => $quantity,
                    ]);
                }
            }

            AuditLog::record($staffId, 'product.created', "Added product {$item->name} at ₱".number_format((float) $item->base_price, 2));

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

        AuditLog::record($staffId, 'product.price_changed', "Changed {$item->name} price from {$change}");
    }

    /**
     * Blank rows are dropped and the same ingredient listed twice is added up.
     *
     * @return array<int, float> ingredient_id => quantity per cup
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
