<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The shift-end blind count. The cashier never sees system_est_quantity —
 * it's snapshotted from current_stock at count time, purely so the admin
 * has something to compare the count against later. counted_quantity
 * overwrites ingredients.current_stock directly, no admin approval step.
 */
class StockCountService
{
    /**
     * @param  array<int, numeric>  $counts  ingredient_id => counted_quantity
     * @param  array<int, ?string>  $remarks  ingredient_id => remarks
     * @return array{counted: int, variances: int} how many ingredients were counted, and how many didn't match the system estimate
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

                $countedQuantity = (float) $countedQuantity;
                $systemEstimate = (float) $ingredient->current_stock;
                $variance = round($countedQuantity - $systemEstimate, 2);

                if ($variance !== 0.0) {
                    $varianceCount++;
                }

                $transaction = InventoryTransaction::create([
                    'ingredient_id' => $ingredient->ingredient_id,
                    'user_id' => $cashier->user_id,
                    'transaction_date' => today(),
                    'quantity' => $countedQuantity,
                    'unit' => $ingredient->unit,
                    'transaction_type' => 'stock_count',
                ]);

                $transaction->stockCount()->create([
                    'system_est_quantity' => $systemEstimate,
                    'counted_quantity' => $countedQuantity,
                    'variance' => $variance,
                    'remarks' => $remarks[$ingredientId] ?? null,
                ]);

                $ingredient->update(['current_stock' => $countedQuantity]);
            }

            $counted = count($counts);

            if (! $cashier->isSuperAdmin()) {
                AuditLog::record($cashier->user_id, 'stock.counted', "Counted {$counted} ".str('ingredient')->plural($counted).", {$varianceCount} with variance");
            }

            return ['counted' => $counted, 'variances' => $varianceCount];
        });
    }
}
