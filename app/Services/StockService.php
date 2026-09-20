<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\ProductStockEntry;
use App\Models\Replenishment;
use Illuminate\Support\Facades\DB;

/**
 * Stock changes that come from the Restock form and the Products page.
 * Each method runs in one transaction and returns nothing but a message to show.
 */
class StockService
{
    /**
     * A purchase of an ingredient: adds to stock and writes a `replenishments` row.
     */
    public function restockIngredient(int $ingredientId, array $data, int $staffId): string
    {
        return DB::transaction(function () use ($ingredientId, $data, $staffId) {
            $ingredient = Ingredient::whereKey($ingredientId)->lockForUpdate()->firstOrFail();

            Replenishment::create([
                'ingredient_id' => $ingredient->id,
                'staff_id' => $staffId,
                'quantity_added' => $data['quantity_added'],
                'cost' => $data['cost'] ?? 0,
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $ingredient->increment('quantity_on_hand', $data['quantity_added']);

            if ($ingredient->category === 'raw' && ! empty($data['expiration_date'])) {
                $ingredient->update(['expiration_date' => $data['expiration_date']]);
            }

            return "Restock recorded: +{$data['quantity_added']} {$ingredient->unit} {$ingredient->name}.";
        });
    }

    /**
     * A purchase of a counted product (canned drinks): adds cans and writes a
     * `product_stock_entries` row.
     */
    public function restockProduct(int $menuItemId, array $data, int $staffId): string
    {
        return DB::transaction(function () use ($menuItemId, $data, $staffId) {
            $product = MenuItem::whereKey($menuItemId)->lockForUpdate()->firstOrFail();

            $before = (int) $product->quantity_on_hand;
            $added = (int) $data['quantity_added'];

            $product->increment('quantity_on_hand', $added);

            ProductStockEntry::create([
                'menu_item_id' => $product->id,
                'staff_id' => $staffId,
                'type' => 'restock',
                'quantity_before' => $before,
                'quantity_after' => $before + $added,
                'cost' => $data['cost'] ?? 0,
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            return "Restock recorded: +{$added} {$product->name}.";
        });
    }

    /**
     * Admin edit of a counted product. The threshold always saves; the can count
     * only changes (and is logged as a correction) when it differs from the
     * number the admin was shown, so a sale made in the meantime isn't overwritten.
     */
    public function updateProduct(int $menuItemId, int $quantity, int $shownQuantity, int $threshold, ?string $reason, int $staffId): void
    {
        DB::transaction(function () use ($menuItemId, $quantity, $shownQuantity, $threshold, $reason, $staffId) {
            $product = MenuItem::whereKey($menuItemId)->lockForUpdate()->firstOrFail();

            $before = (int) $product->quantity_on_hand;
            $edited = $quantity !== $shownQuantity;

            $product->min_stock_threshold = $threshold;
            if ($edited) {
                $product->quantity_on_hand = $quantity;
            }
            $product->save();

            if ($edited) {
                ProductStockEntry::create([
                    'menu_item_id' => $product->id,
                    'staff_id' => $staffId,
                    'type' => 'correction',
                    'quantity_before' => $before,
                    'quantity_after' => $quantity,
                    'entry_date' => today(),
                    'notes' => $reason,
                ]);
            }
        });
    }
}
