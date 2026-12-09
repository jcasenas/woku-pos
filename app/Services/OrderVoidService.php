<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderVoidService
{
    public const REASON_LABELS = [
        'wrong_item'   => 'Wrong item',
        'changed_mind' => 'Customer changed mind',
        'walked_away'  => 'Customer walked away',
        'duplicate'    => 'Rang up twice',
        'other'        => 'Other',
    ];

    /**
     * Voids the order and restocks canned drinks. Returns false (and does
     * nothing) if it was already voided, so calling it twice is safe.
     */
    public function void(Order $order, User $approver, string $reason, ?string $note, string $by): bool
    {
        return DB::transaction(function () use ($order, $approver, $reason, $note, $by) {
            $order = Order::whereKey($order->order_id)->lockForUpdate()->first();

            if (! $order || $order->order_status === 'voided') {
                return false;
            }

            $restocked = $this->restockCannedDrinks($order, $approver);

            // synced_at = null so the next push sends the voided status up.
            $order->update(['order_status' => 'voided', 'synced_at' => null]);

            AuditLog::record(
                $approver->user_id,
                'order.voided',
                "Voided order #{$order->order_number} (₱".number_format((float) $order->total, 2).'): '
                    .(self::REASON_LABELS[$reason] ?? $reason)
                    .(filled($note) ? ' — '.$note : '')
                    ." · by {$by}"
            );

            if ($restocked > 0) {
                AuditLog::record(
                    $approver->user_id,
                    'stock.restored',
                    "Restored {$restocked} canned ".str('drink')->plural($restocked)
                        ." to stock via void of order #{$order->order_number}"
                );
            }

            return true;
        });
    }

    private function restockCannedDrinks(Order $order, User $approver): int
    {
        $order->loadMissing('items.menuItem.ingredients');
        $cans = 0;

        foreach ($order->items as $item) {
            $menu = $item->menuItem;
            if (! $menu || ! $menu->isCannedDrink()) {
                continue;
            }

            foreach ($menu->ingredients as $ingredient) {
                $restored = (float) $ingredient->pivot->estimate_portion * $item->quantity;

                Ingredient::where('ingredient_id', $ingredient->ingredient_id)
                    ->increment('current_stock', $restored);

                InventoryTransaction::create([
                    'ingredient_id'    => $ingredient->ingredient_id,
                    'user_id'          => $approver->user_id,
                    'order_id'         => $order->order_id,
                    'transaction_date' => today(),
                    'quantity'         => $restored,
                    'unit'             => $ingredient->unit,
                    'transaction_type' => 'stock_in',
                ]);
            }

            $cans += $item->quantity;
        }

        return $cans;
    }
}