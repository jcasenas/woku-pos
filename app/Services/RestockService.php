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
 *
 * Expiry handling: when a new batch lands, every *earlier* stock-in for
 * that ingredient has its expiry_date nulled. Rationale: once the shelf
 * is restocked, the physical stock is consolidated — the stall doesn't
 * track per-batch consumption (there's no FIFO ledger), so the only
 * expiry that means anything is the newest batch's. Clearing the older
 * anchors also means a fully consumed batch can't linger in the UI as a
 * phantom "expires tomorrow" badge just because nobody zeroed the
 * ingredient at the moment of consumption.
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

            // The shelf just got restocked, so the stock on hand is the
            // new batch (plus whatever wasn't consumed from older ones —
            // but the stall has no per-batch ledger to say which). Null
            // every earlier batch's expiry_date so only this batch drives
            // the "expires in N days" badge from here on.
            $this->clearEarlierExpiryAnchors($ingredient, $transaction->transaction_id);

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

    /**
     * Null the expiry_date on every stock-in for this ingredient older
     * than the one just created. Rows themselves are preserved so the
     * restock history (cost, receipt number, date purchased) stays intact
     * — only the expiry anchor is dropped, since a stale batch's expiry
     * no longer describes what's on the shelf.
     */
    private function clearEarlierExpiryAnchors(Ingredient $ingredient, int $keepTransactionId): void
    {
        $transactionIds = InventoryTransaction::query()
            ->where('ingredient_id', $ingredient->ingredient_id)
            ->where('transaction_type', 'stock_in')
            ->where('transaction_id', '!=', $keepTransactionId)
            ->pluck('transaction_id');

        if ($transactionIds->isEmpty()) {
            return;
        }

        // Single UPDATE against the child table. Scoped to rows that
        // actually have an expiry so the affected count stays honest
        // and MySQL doesn't rewrite untouched rows.
        \App\Models\StockIn::whereIn('transaction_id', $transactionIds)
            ->whereNotNull('expiry_date')
            ->update(['expiry_date' => null]);
    }

    private function fmt(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2), '0'), '.');
    }
}