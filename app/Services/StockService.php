<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\ProductStockEntry;
use App\Models\Replenishment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stock changes that come from the Restock form and the Products page.
 * Each method runs in one transaction and returns a message to show.
 */
class StockService
{
    /**
     * A purchase of an ingredient: adds to stock (converted to the ingredient's own
     * unit) and writes a `replenishments` row. The total cost is worked out here from
     * the unit cost, so it can't disagree with the quantity.
     *
     * @param  array{quantity_added: numeric, unit?: ?string, unit_cost?: numeric|null, entry_date: string, notes?: ?string, expiration_date?: ?string}  $data
     */
    public function restockIngredient(int $ingredientId, array $data, int $staffId): string
    {
        return DB::transaction(function () use ($ingredientId, $data, $staffId) {
            $ingredient = Ingredient::whereKey($ingredientId)->lockForUpdate()->firstOrFail();

            $unit = filled($data['unit'] ?? null) ? $data['unit'] : $ingredient->unit;
            $entered = (float) $data['quantity_added'];
            $added = StockUnits::toBase($entered, $unit, $ingredient->unit);

            if ($added === null) {
                throw new InvalidArgumentException("{$unit} is not a unit {$ingredient->name} can be restocked in.");
            }

            $totalCost = round($entered * (float) ($data['unit_cost'] ?? 0), 2);

            $notes = $data['notes'] ?? null;
            if ($unit !== $ingredient->unit) {
                $entry = 'Entered as '.$this->fmt($entered).' '.$unit;
                $notes = filled($notes) ? "{$notes} ({$entry})" : $entry;
            }

            Replenishment::create([
                'ingredient_id' => $ingredient->id,
                'staff_id' => $staffId,
                'quantity_added' => $added,
                'cost' => $totalCost,
                'entry_date' => $data['entry_date'],
                'notes' => filled($notes) ? mb_substr($notes, 0, 255) : null,
            ]);

            $ingredient->increment('quantity_on_hand', $added);

            if ($ingredient->category === 'raw' && ! empty($data['expiration_date'])) {
                $ingredient->update(['expiration_date' => $data['expiration_date']]);
            }

            $what = '+'.$this->fmt($entered).' '.$unit.' '.$ingredient->name;
            $converted = $unit !== $ingredient->unit ? ' ('.$this->fmt($added).' '.$ingredient->unit.' added to stock)' : '';

            AuditLog::record($staffId, 'stock.restocked', "Restocked {$what}{$converted}, ₱".number_format($totalCost, 2));

            return "Restock recorded: {$what}{$converted}.";
        });
    }

    /**
     * A purchase of a counted product (canned drinks): adds cans and writes a
     * `product_stock_entries` row.
     *
     * @param  array{quantity_added: numeric, unit_cost?: numeric|null, entry_date: string, notes?: ?string}  $data
     */
    public function restockProduct(int $menuItemId, array $data, int $staffId): string
    {
        return DB::transaction(function () use ($menuItemId, $data, $staffId) {
            $product = MenuItem::whereKey($menuItemId)->lockForUpdate()->firstOrFail();

            $before = (int) $product->quantity_on_hand;
            $added = (int) $data['quantity_added'];
            $totalCost = round($added * (float) ($data['unit_cost'] ?? 0), 2);

            $product->increment('quantity_on_hand', $added);

            ProductStockEntry::create([
                'menu_item_id' => $product->id,
                'staff_id' => $staffId,
                'type' => 'restock',
                'quantity_before' => $before,
                'quantity_after' => $before + $added,
                'cost' => $totalCost,
                'entry_date' => $data['entry_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            AuditLog::record($staffId, 'stock.restocked', "Restocked +{$added} {$product->name} cans, ₱".number_format($totalCost, 2));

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

                AuditLog::record($staffId, 'stock.corrected', "Changed {$product->name} cans from {$before} to {$quantity}: {$reason}");
            }
        });
    }

    private function fmt(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }
}
