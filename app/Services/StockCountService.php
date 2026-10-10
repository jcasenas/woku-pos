<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\StockIn;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockCountService
{
    /**
     * Cashier's shift-end count. Observation only — does not change stock.
     *
     * The quantity the cashier enters is in the ingredient's count unit
     * (stock_unit, or its recipe unit when no override is set). Both the
     * recorded transaction and the variance comparison happen in the
     * recipe unit, so the numbers on this row line up with current_stock.
     *
     * @param  array<int, numeric>  $counts   ingredient_id => counted_quantity (in count unit)
     * @param  array<int, ?string>  $remarks  ingredient_id => remarks
     * @return array{counted: int, variances: int}
     */
    public function submit(array $counts, array $remarks, User $cashier): array
    {
        return DB::transaction(function () use ($counts, $remarks, $cashier) {
            $ingredients = Ingredient::whereIn('ingredient_id', array_keys($counts))
                ->lockForUpdate()
                ->get()
                ->keyBy('ingredient_id');

            $varianceCount = 0;

            foreach ($counts as $ingredientId => $countedQuantity) {
                $ingredient = $ingredients->get($ingredientId);
                if (! $ingredient) {
                    continue;
                }

                // Convert from count unit to recipe unit.
                $countedQuantity = (float) $countedQuantity * $ingredient->countUnitFactor();

                $systemEstimate = (float) $ingredient->current_stock;
                $variance = round($countedQuantity - $systemEstimate, 2);

                if ($variance !== 0.0) {
                    $varianceCount++;
                }

                $transaction = InventoryTransaction::create([
                    'ingredient_id'    => $ingredient->ingredient_id,
                    'user_id'          => $cashier->user_id,
                    'transaction_date' => today(),
                    'quantity'         => $countedQuantity,
                    'unit'             => $ingredient->unit,
                    'transaction_type' => 'stock_count',
                ]);

                $transaction->stockCount()->create([
                    'system_est_quantity' => $systemEstimate,
                    'counted_quantity'    => $countedQuantity,
                    'variance'            => $variance,
                    'remarks'             => $remarks[$ingredientId] ?? null,
                ]);

                // Deliberately no write to ingredients.current_stock.
                // The count is an observation, not a correction.
            }

            $counted = count($counts);

            if (! $cashier->isSuperAdmin()) {
                AuditLog::record(
                    $cashier->user_id,
                    'stock.counted',
                    "Counted {$counted} ".str('ingredient')->plural($counted).", {$varianceCount} with a variance"
                );
            }

            return ['counted' => $counted, 'variances' => $varianceCount];
        });
    }

    /**
     * Admin's direct correction. Records the same stock_count observation
     * as submit(), and additionally writes current_stock — the admin is
     * overriding the system's number, not observing it.
     *
     * When the correction changes stock, the movement is also written to
     * the ledger as a stock_in or stock_out row, so the Inventory Report
     * can see where the number moved. The stock_count row remains the
     * audit record of the observation itself.
     *
     * Downward corrections are labeled 'correction' on the ledger row so
     * the Inventory Report can give them their own column, separate from
     * sale-driven stock_outs and physical disposals. Upward corrections
     * stay plain stock_ins.
     *
     * The value the admin entered is in the recipe unit, matching the
     * "On hand" column in Inventory. No unit conversion happens here.
     *
     * @param  array<int, numeric>  $counts   ingredient_id => new_quantity (in recipe unit)
     * @param  array<int, ?string>  $remarks  ingredient_id => remarks
     * @return array{counted: int, variances: int}
     */
    public function correct(array $counts, array $remarks, User $admin): array
    {
        return DB::transaction(function () use ($counts, $remarks, $admin) {
            $ingredients = Ingredient::whereIn('ingredient_id', array_keys($counts))
                ->lockForUpdate()
                ->get()
                ->keyBy('ingredient_id');

            $varianceCount = 0;

            foreach ($counts as $ingredientId => $newQuantity) {
                $ingredient = $ingredients->get($ingredientId);
                if (! $ingredient) {
                    continue;
                }

                $newQuantity = (float) $newQuantity;
                $systemEstimate = (float) $ingredient->current_stock;
                $variance = round($newQuantity - $systemEstimate, 2);

                if ($variance !== 0.0) {
                    $varianceCount++;
                }

                // Observation record — always written, even when variance
                // is zero, so the count history is complete.
                $transaction = InventoryTransaction::create([
                    'ingredient_id'    => $ingredient->ingredient_id,
                    'user_id'          => $admin->user_id,
                    'transaction_date' => today(),
                    'quantity'         => $newQuantity,
                    'unit'             => $ingredient->unit,
                    'transaction_type' => 'stock_count',
                ]);

                $transaction->stockCount()->create([
                    'system_est_quantity' => $systemEstimate,
                    'counted_quantity'    => $newQuantity,
                    'variance'            => $variance,
                    'remarks'             => $remarks[$ingredientId] ?? null,
                ]);

                // Ledger record — only written when stock actually moves,
                // so a no-op correction (variance zero) doesn't clutter the
                // movement history with a zero-quantity row.
                if ($variance != 0.0) {
                    $movementQty = abs($variance);
                    $movementType = $variance > 0 ? 'stock_in' : 'stock_out';

                    InventoryTransaction::create([
                        'ingredient_id'    => $ingredient->ingredient_id,
                        'user_id'          => $admin->user_id,
                        'transaction_date' => today(),
                        'quantity'         => $movementQty,
                        'unit'             => $ingredient->unit,
                        'transaction_type' => $movementType,
                        // Downward corrections are their own category on
                        // the ledger so the Inventory Report can separate
                        // them from sales and disposals. Upward corrections
                        // stay plain stock_ins with no reason.
                        'stock_out_reason' => $variance < 0 ? 'correction' : null,
                    ]);
                }

                $ingredient->update(['current_stock' => $newQuantity]);

                // If the correction zeroes the ingredient out, drop the
                // expiry anchors on its historical stock-ins. The rows
                // stay for audit, but their expiry_date becomes null so
                // they stop being considered by nextExpiringBatch().
                if ($newQuantity <= 0) {
                    $this->clearExpiryAnchors($ingredient);
                }
            }

            $counted = count($counts);

            if (! $admin->isSuperAdmin()) {
                AuditLog::record(
                    $admin->user_id,
                    'stock.corrected',
                    "Corrected {$counted} ".str('ingredient')->plural($counted).", {$varianceCount} with a variance"
                );
            }

            return ['counted' => $counted, 'variances' => $varianceCount];
        });
    }

    /**
     * Set expiry_date to null on every stock-in row for this ingredient
     * that still has one. Called when a correction drops current_stock to
     * zero — nothing on the shelf means nothing to expire.
     *
     * The stock-in rows themselves are preserved so the restock history
     * (cost, receipt number, date purchased) stays intact.
     *
     * Implemented as a single bulk UPDATE against the child table so a
     * malformed relation (a stock_in transaction with no stock_ins row)
     * can't throw halfway through and leave some anchors uncleared.
     */
    private function clearExpiryAnchors(Ingredient $ingredient): void
    {
        $transactionIds = InventoryTransaction::query()
            ->where('ingredient_id', $ingredient->ingredient_id)
            ->where('transaction_type', 'stock_in')
            ->pluck('transaction_id');

        if ($transactionIds->isEmpty()) {
            return;
        }

        StockIn::whereIn('transaction_id', $transactionIds)
            ->whereNotNull('expiry_date')
            ->update(['expiry_date' => null]);
    }
}