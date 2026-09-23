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
 * No unit conversion here: quantity_added is entered directly in the
 * ingredient's own unit. (Nothing in the current models/services references
 * a unit-conversion helper, so this doesn't reintroduce one.)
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

            $added = (float) $data['quantity_added'];
            $totalCost = round($added * (float) ($data['unit_cost'] ?? 0), 2);

            $transaction = InventoryTransaction::create([
                'ingredient_id' => $ingredient->ingredient_id,
                'user_id' => $admin->user_id,
                'transaction_date' => $data['entry_date'],
                'quantity' => $added,
                'unit' => $ingredient->unit,
                'transaction_type' => 'stock_in',
            ]);

            $transaction->stockIn()->create([
                'cost' => $totalCost,
                'expiry_date' => $data['expiry_date'] ?? null,
                'receipt_no' => $data['receipt_no'] ?? null,
            ]);

            $ingredient->increment('current_stock', $added);

            AuditLog::record($admin->user_id, 'stock.restocked', "Restocked +{$this->fmt($added)} {$ingredient->unit} {$ingredient->ingredient_name}, ₱".number_format($totalCost, 2));

            return "Restock recorded: +{$this->fmt($added)} {$ingredient->unit} {$ingredient->ingredient_name}.";
        });
    }

    private function fmt(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }
}
