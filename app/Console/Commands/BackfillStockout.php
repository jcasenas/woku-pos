<?php

namespace App\Console\Commands;

use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * One-time backfill: writes synthetic stock_out rows for every completed
 * order that predates the ledger change.
 *
 * The ledger doesn't record stock_out until OrderService starts writing
 * it. Any order that was placed before that change has no stock_out rows,
 * which means the Inventory Report's Beginning Balance reconstruction
 * will be wrong for those days (it assumes the ledger is complete).
 *
 * This command walks historical orders, recomputes what each one consumed
 * from the current recipes, and writes stock_out rows dated to each
 * order's timestamp.
 *
 * Idempotent: skips any order that already has a stock_out row with that
 * order_id. Safe to re-run.
 *
 * Usage:
 *   php artisan inventory:backfill-stock-out
 *   php artisan inventory:backfill-stock-out --dry-run
 */
class BackfillStockOut extends Command
{
    protected $signature = 'inventory:backfill-stock-out {--dry-run : Show what would be written without writing it}';

    protected $description = 'Write stock_out ledger rows for orders placed before the ledger was introduced';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        // Orders that don't already have stock_out rows.
        $ordersWithoutLedger = Order::query()
            ->where('order_status', 'completed')
            ->whereDoesntHave('items', function ($q) {
                // No constraint on items — we're checking the transaction table.
            })
            ->whereNotIn('order_id', function ($sub) {
                $sub->select('order_id')
                    ->from('inventory_transactions')
                    ->whereNotNull('order_id')
                    ->where('transaction_type', 'stock_out');
            })
            ->with('items.menuItem.ingredients', 'items.toppings.ingredients', 'cashier')
            ->get();

        if ($ordersWithoutLedger->isEmpty()) {
            $this->info('Nothing to backfill — every order already has stock_out rows.');

            return self::SUCCESS;
        }

        $this->info($ordersWithoutLedger->count().' order(s) need backfilling.');

        if ($dryRun) {
            $this->table(
                ['Order', 'Date', 'Items'],
                $ordersWithoutLedger->map(fn ($o) => [
                    $o->order_number,
                    $o->created_at->format('Y-m-d H:i'),
                    $o->items->count(),
                ])->all()
            );

            $this->warn('Dry run — nothing written.');

            return self::SUCCESS;
        }

        $written = 0;
        $skipped = 0;

        foreach ($ordersWithoutLedger as $order) {
            // Determine the user to attribute the movement to. The order's
            // cashier is the most accurate. Fall back to the super admin
            // if the cashier account was removed.
            $userId = $order->cashier_id
                ?? User::where('role', 'super_admin')->value('user_id')
                ?? User::orderBy('user_id')->value('user_id');

            if (! $userId) {
                $this->warn("Skipping order {$order->order_number}: no user to attribute the movement to.");
                $skipped++;
                continue;
            }

            $usage = [];

            foreach ($order->items as $item) {
                $menu = $item->menuItem;
                if (! $menu) {
                    continue;
                }

                foreach ($menu->ingredients as $ingredient) {
                    $portion = (float) $ingredient->pivot->estimate_portion;
                    $usage[$ingredient->ingredient_id] = ($usage[$ingredient->ingredient_id] ?? 0) + $portion * $item->quantity;
                }

                foreach ($item->toppings as $topping) {
                    foreach ($topping->ingredients as $ingredient) {
                        $portion = (float) $ingredient->pivot->estimate_portion;
                        $usage[$ingredient->ingredient_id] = ($usage[$ingredient->ingredient_id] ?? 0) + $portion * $item->quantity;
                    }
                }
            }

            DB::transaction(function () use ($order, $usage, $userId, &$written) {
                foreach ($usage as $ingredientId => $qty) {
                    $ingredient = \App\Models\Ingredient::find($ingredientId);
                    if (! $ingredient) {
                        continue;
                    }

                    InventoryTransaction::create([
                        'ingredient_id'    => $ingredientId,
                        'user_id'          => $userId,
                        'order_id'         => $order->order_id,
                        'transaction_date' => $order->created_at->toDateString(),
                        'quantity'         => $qty,
                        'unit'             => $ingredient->unit,
                        'transaction_type' => 'stock_out',
                        // Note: created_at defaults to now() via useCurrent().
                        // For a backfill we want it to reflect the actual
                        // order time. Set it explicitly.
                    ]);

                    // Override the useCurrent() default so the backfilled
                    // row lands on the order's actual date.
                    InventoryTransaction::where('order_id', $order->order_id)
                        ->where('ingredient_id', $ingredientId)
                        ->where('transaction_type', 'stock_out')
                        ->update(['created_at' => $order->created_at]);

                    $written++;
                }
            });

            $this->line("Backfilled order {$order->order_number} ({$order->created_at->format('M j, Y')})");
        }

        $this->newLine();
        $this->info("Done. {$written} stock_out row(s) written, {$skipped} order(s) skipped.");

        return self::SUCCESS;
    }
}