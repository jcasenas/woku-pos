<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stock changes that come from the Restock form and the shift-end count flow.
 * Canned drinks are ingredients now, so there's only one set of methods —
 * the old restockProduct()/updateProduct() split is gone.
 */
class StockService
{
    /**
     * A purchase: adds to stock (converted to the ingredient's own unit) and
     * writes an inventory_transactions + stock_ins row. The total cost is
     * worked out here from the unit cost, so it can't disagree with the quantity.
     *
     * @param  array{quantity_added: numeric, unit?: ?string, unit_cost?: numeric|null, entry_date: string, receipt_no?: ?string, expiry_date?: ?string}  $data
     */
    public function stockIn(int $ingredientId, array $data, int $userId): string
    {
        return DB::transaction(function () use ($ingredientId, $data, $userId) {
            $ingredient = Ingredient::whereKey($ingredientId)->lockForUpdate()->firstOrFail();

            $unit = filled($data['unit'] ?? null) ? $data['unit'] : $ingredient->unit;
            $entered = (float) $data['quantity_added'];
            $added = StockUnits::toBase($entered, $unit, $ingredient->unit);

            if ($added === null) {
                throw new InvalidArgumentException("{$unit} is not a unit {$ingredient->ingredient_name} can be restocked in.");
            }

            $totalCost = round($entered * (float) ($data['unit_cost'] ?? 0), 2);

            $transaction = InventoryTransaction::create([
                'ingredient_id' => $ingredient->ingredient_id,
                'user_id' => $userId,
                'transaction_date' => $data['entry_date'],
                'quantity' => $added,
                'transaction_type' => 'stock_in',
            ]);

            $transaction->stockIn()->create([
                'cost' => $totalCost,
                'expiry_date' => $data['expiry_date'] ?? null,
                'receipt_no' => $data['receipt_no'] ?? null,
            ]);

            $ingredient->increment('current_stock', $added);

            $what = '+'.$this->fmt($entered).' '.$unit.' '.$ingredient->ingredient_name;
            $converted = $unit !== $ingredient->unit ? ' ('.$this->fmt($added).' '.$ingredient->unit.' added to stock)' : '';

            AuditLog::record($userId, 'stock.restocked', "Restocked {$what}{$converted}, ₱".number_format($totalCost, 2));

            return "Restock recorded: {$what}{$converted}.";
        });
    }

    /**
     * A stock count for one ingredient — blind from the cashier's side (they
     * never see $systemEstimate). The counted quantity becomes the new
     * current_stock straight away; system_est_quantity is kept only as a
     * reference for the admin, it doesn't gate anything.
     */
    public function stockCount(int $ingredientId, float $countedQuantity, ?string $remarks, int $userId): string
    {
        return DB::transaction(function () use ($ingredientId, $countedQuantity, $remarks, $userId) {
            $ingredient = Ingredient::whereKey($ingredientId)->lockForUpdate()->firstOrFail();

            $systemEstimate = (float) $ingredient->current_stock;
            $variance = round($countedQuantity - $systemEstimate, 2);

            $transaction = InventoryTransaction::create([
                'ingredient_id' => $ingredient->ingredient_id,
                'user_id' => $userId,
                'transaction_date' => today(),
                'quantity' => $countedQuantity,
                'transaction_type' => 'stock_count',
            ]);

            $transaction->stockCount()->create([
                'system_est_quantity' => $systemEstimate,
                'counted_quantity' => $countedQuantity,
                'variance' => $variance,
                'remarks' => $remarks,
            ]);

            $ingredient->update(['current_stock' => $countedQuantity]);

            AuditLog::record($userId, 'stock.counted', "Counted {$ingredient->ingredient_name}: {$this->fmt($countedQuantity)} {$ingredient->unit} (system estimate {$this->fmt($systemEstimate)}, variance {$this->fmt($variance)})");

            return "Count recorded: {$ingredient->ingredient_name} set to {$this->fmt($countedQuantity)} {$ingredient->unit}.";
        });
    }

    /**
     * An admin directly editing an ingredient's stock outside the shift-count
     * flow (e.g. from the Inventory page). Reuses the same stock_count shape
     * so it shows up in the same history, just logged under a distinct
     * action so it reads as a manual correction rather than a shift count.
     */
    public function correctIngredient(int $ingredientId, float $newQuantity, string $reason, int $userId): void
    {
        DB::transaction(function () use ($ingredientId, $newQuantity, $reason, $userId) {
            $ingredient = Ingredient::whereKey($ingredientId)->lockForUpdate()->firstOrFail();
            $before = (float) $ingredient->current_stock;

            $transaction = InventoryTransaction::create([
                'ingredient_id' => $ingredient->ingredient_id,
                'user_id' => $userId,
                'transaction_date' => today(),
                'quantity' => $newQuantity,
                'transaction_type' => 'stock_count',
            ]);

            $transaction->stockCount()->create([
                'system_est_quantity' => $before,
                'counted_quantity' => $newQuantity,
                'variance' => round($newQuantity - $before, 2),
                'remarks' => $reason,
            ]);

            $ingredient->update(['current_stock' => $newQuantity]);

            AuditLog::record($userId, 'stock.corrected', "Changed {$ingredient->ingredient_name} from {$this->fmt($before)} to {$this->fmt($newQuantity)} {$ingredient->unit}: {$reason}");
        });
    }

    private function fmt(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }
}
