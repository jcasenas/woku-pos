<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A purchase entry — adds to stock and logs it as a stock_in.
 *
 * The admin enters quantity in the ingredient's count unit (stock_unit
 * when set, otherwise the recipe unit). Conversion to the recipe unit
 * happens here, so current_stock and every ledger row are always in the
 * recipe unit — the same unit every other part of the app writes in.
 *
 * Unit cost is per count unit (what the supplier charged per pack, per
 * bundle, per head), not per recipe unit. This matches how receipts and
 * purchase orders are actually written.
 */
class RestockService
{
    /**
     * @param  array{quantity_added: numeric, unit_cost?: numeric|null, entry_date: string, receipt_no?: ?string, expiry_date?: ?string}  $data
     */
    public function stockIn(int $ingredientId, array $data, User $admin): string
    {
        return DB::transaction(function () use ($ingredientId, $data, $admin) {
            $ingredient = Ingredient::whereKey($ingredientId)->lockForUpdate()->firstOrFail();

            $entered = (float) $data['quantity_added'];
            $factor  = $ingredient->countUnitFactor();
            $added   = $entered * $factor;

            $unitCost  = (float) ($data['unit_cost'] ?? 0);
            $totalCost = round($entered * $unitCost, 2);

            $transaction = InventoryTransaction::create([
                'ingredient_id'    => $ingredient->ingredient_id,
                'user_id'          => $admin->user_id,
                'transaction_date' => $data['entry_date'],
                'quantity'         => $added,
                'unit'             => $ingredient->unit,
                'transaction_type' => 'stock_in',
            ]);

            $transaction->stockIn()->create([
                'cost'        => $totalCost,
                'expiry_date' => $data['expiry_date'] ?? null,
                'receipt_no'  => $data['receipt_no'] ?? null,
            ]);

            $ingredient->increment('current_stock', $added);

            $countUnit = $ingredient->countUnit();
            $what      = '+'.$this->fmt($entered).' '.$countUnit.' '.$ingredient->ingredient_name;

            // Only show the recipe-unit conversion when it's actually
            // different — otherwise it's just noise.
            $converted = $factor !== 1.0
                ? ' ('.$this->fmt($added).' '.$ingredient->unit.' in stock)'
                : '';

            AuditLog::record(
                $admin->user_id,
                'stock.restocked',
                "Restocked {$what}{$converted}, ₱".number_format($totalCost, 2)
            );

            return "Restock recorded: {$what}{$converted}.";
        });
    }

    private function fmt(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }
}