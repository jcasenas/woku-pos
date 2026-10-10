<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a disposal of an ingredient — waste, spill, expiry, or other.
 *
 * A disposal is a real stock_out: it removes stock from the shelf and
 * decrements ingredients.current_stock. It's distinguished from a
 * sale-driven stock_out by `stock_out_reason`, which drives the
 * Disposed column in the Inventory Report.
 *
 * No admin approval required — cashiers and admins can both record
 * disposals. The Stock Variance report exists to surface drift over
 * time, so a disposal doesn't need a second pair of eyes at write time.
 */
class DisposalService
{
    /**
     * @param  int     $ingredientId
     * @param  float   $quantity      in the ingredient's recipe unit
     * @param  string  $reason        one of: waste, spill, expired, other
     * @param  ?string $notes         optional free-text, max 255
     * @param  User    $user
     * @return InventoryTransaction
     *
     * @throws ValidationException  if the reason is invalid, the ingredient
     *                              doesn't exist, or the quantity exceeds
     *                              what's on hand
     */
    public function dispose(int $ingredientId, float $quantity, string $reason, ?string $notes, User $user): InventoryTransaction
    {
        $allowedReasons = ['waste', 'spill', 'expired', 'other'];

        if (! in_array($reason, $allowedReasons, true)) {
            throw ValidationException::withMessages([
                'reason' => 'Pick a valid disposal reason.',
            ]);
        }

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($ingredientId, $quantity, $reason, $notes, $user) {
            $ingredient = Ingredient::where('ingredient_id', $ingredientId)
                ->lockForUpdate()
                ->first();

            if (! $ingredient) {
                throw ValidationException::withMessages([
                    'ingredient_id' => 'Ingredient not found.',
                ]);
            }

            if (! $ingredient->is_active) {
                throw ValidationException::withMessages([
                    'ingredient_id' => "{$ingredient->ingredient_name} is archived and can't be disposed.",
                ]);
            }

            if ((float) $ingredient->current_stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$ingredient->current_stock} {$ingredient->unit} of {$ingredient->ingredient_name} on hand — can't dispose {$quantity}.",
                ]);
            }

            $transaction = InventoryTransaction::create([
                'ingredient_id'    => $ingredient->ingredient_id,
                'user_id'          => $user->user_id,
                'order_id'         => null,
                'transaction_date' => today(),
                'quantity'         => $quantity,
                'unit'             => $ingredient->unit,
                'transaction_type' => 'stock_out',
                'stock_out_reason' => $reason,
            ]);

            // Actually remove the stock.
            $ingredient->decrement('current_stock', $quantity);

            // If the disposal zeroes the ingredient out, drop the expiry
            // anchors on its historical stock-ins — nothing on the shelf
            // means nothing to expire. Same rule as StockCountService::
            // correct() when a correction hits zero.
            $newStock = (float) $ingredient->fresh()->current_stock;
            if ($newStock <= 0) {
                $this->clearExpiryAnchors($ingredient);
            }

            if (! $user->isSuperAdmin()) {
                $label = InventoryTransaction::STOCK_OUT_REASON_LABELS[$reason] ?? $reason;
                $desc = "Disposed {$quantity} {$ingredient->unit} of {$ingredient->ingredient_name} ({$label})";
                if (filled($notes)) {
                    $desc .= ' — '.$notes;
                }
                AuditLog::record($user->user_id, 'stock.disposed', $desc);
            }

            return $transaction;
        });
    }

    /**
     * Null out expiry_date on every stock-in row for this ingredient
     * that still has one. Called when a disposal brings current_stock
     * to zero.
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

        \App\Models\StockIn::whereIn('transaction_id', $transactionIds)
            ->whereNotNull('expiry_date')
            ->update(['expiry_date' => null]);
    }
}