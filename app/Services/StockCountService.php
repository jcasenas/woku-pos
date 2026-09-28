<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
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
     * Admin's direct correction. Records the same rows as submit() but
     * writes current_stock immediately — the admin is overriding the
     * system's number, not observing it.
     *
     * The value the admin entered is in the count unit; it gets converted
     * to the recipe unit before being written to current_stock.
     *
     * @param  array<int, numeric>  $counts   ingredient_id => new_quantity (in count unit)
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

                // The admin's value is already in the recipe unit — it's the
                // same number they see in the Inventory table's "On hand"
                // column. No conversion needed here.
                $newQuantity = (float) $newQuantity;

                $systemEstimate = (float) $ingredient->current_stock;
                $variance = round($newQuantity - $systemEstimate, 2);

                if ($variance !== 0.0) {
                    $varianceCount++;
                }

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

                $ingredient->update(['current_stock' => $newQuantity]);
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
}