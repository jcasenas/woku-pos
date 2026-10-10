<?php

namespace App\Services;

use App\Models\SyncState;
use App\Support\SyncSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Tablet-side pull worker. For each table in `pull_order`, fetch every
 * row from the cloud whose `sync_version` is higher than the last
 * version this tablet has seen, and apply it locally.
 *
 * The tablet stores the highest version seen per table in `sync_state`.
 * The next pull asks the cloud for anything strictly greater than that.
 *
 * Rows are matched by `sync_uuid`:
 *   - If a local row with that UUID exists → update it in place.
 *   - If not → insert it (using the cloud's primary key values, which
 *     stay aligned across both databases for a single-tablet install).
 *
 * Special case — notifications: after applying a row, if it is an
 * approved void request, the order is actually voided here. That's
 * what closes the remote-approval loop: cashier sends request,
 * admin approves on their device, tablet pulls and performs the void.
 *
 * Excluded from pull: `audit_logs`, `reports` (admin-side records the
 * tablet produces its own copies of, not consumes), `devices` (never
 * synced).
 */
class SyncPullService
{
    private const HTTP_TIMEOUT = 30;

    public function run(): array
    {
        if (! config('sync.enabled')) {
            return $this->emptySummary('Sync disabled in config.');
        }

        $endpoint = rtrim((string) config('sync.endpoint'), '/');
        $token = (string) config('sync.api_token');

        if ($endpoint === '' || $token === '') {
            return $this->emptySummary('Sync endpoint or token missing.');
        }

        try {
            $health = Http::timeout(5)->get($endpoint.'/health');
            if (! $health->ok() || ! ($health->json('ok') ?? false)) {
                return $this->emptySummary('Cloud health check failed.');
            }
        } catch (ConnectionException $e) {
            return $this->emptySummary('Cloud unreachable.');
        }

        $summary = [
            'pulled' => 0,
            'errors' => 0,
            'tables' => [],
        ];

        foreach (config('sync.pull_order', []) as $table) {
            $result = $this->pullTable($table, $endpoint, $token);
            $summary['pulled'] += $result['pulled'];
            $summary['errors'] += $result['errors'];
            $summary['tables'][$table] = $result;
        }

        return $summary;
    }

    private function pullTable(string $table, string $endpoint, string $token): array
    {
        $modelClass = $this->modelClassFor($table);

        if ($modelClass === null) {
            return ['pulled' => 0, 'errors' => 0];
        }

        $state = SyncState::forTable($table);
        $sinceVersion = $state->lastPulledVersion();

        $pulled = 0;
        $errors = 0;

        while (true) {
            try {
                $response = Http::timeout(self::HTTP_TIMEOUT)
                    ->withToken($token)
                    ->get($endpoint.'/pull', [
                        'table' => $table,
                        'since_version' => $sinceVersion,
                    ]);
            } catch (ConnectionException $e) {
                Log::info("Sync pull network failure on {$table}: {$e->getMessage()}");
                break;
            }

            if (! $response->ok()) {
                Log::warning("Sync pull rejected for {$table}: HTTP {$response->status()}", [
                    'body' => $response->body(),
                ]);
                break;
            }

            $rows = $response->json('rows', []);
            $highestVersion = (int) $response->json('highest_version', $sinceVersion);
            $more = (bool) $response->json('more', false);

            if (empty($rows)) {
                // Nothing new — advance the marker even if it didn't
                // move, and break.
                $state->markPulled($highestVersion);
                break;
            }

            try {
                DB::transaction(function () use ($table, $modelClass, $rows, &$pulled) {
                    $dbTable = (new $modelClass)->getTable();

                    foreach ($rows as $row) {
                        // Strip cloud-only columns the tablet doesn't have.
                        $data = (array) $row;
                        unset($data['synced_at']);   // cloud's synced_at is not
                                                      // meaningful on the tablet

                        // Match by sync_uuid. If a local row exists,
                        // update it. Otherwise insert.
                        $existing = $modelClass::where('sync_uuid', $data['sync_uuid'] ?? null)->first();

                        if ($existing) {
                            DB::table($dbTable)
                                ->where('sync_uuid', $data['sync_uuid'])
                                ->update($data);
                        } else {
                            DB::table($dbTable)->insert($data);
                        }

                        // Locally apply a pull is not a change the tablet
                        // needs to push back — mark it synced immediately.
                        DB::table($dbTable)
                            ->where('sync_uuid', $data['sync_uuid'] ?? '')
                            ->update(['synced_at' => now()]);

                        $pulled++;

                        // Notifications can carry a resolution that
                        // needs to be acted on. See the method for
                        // what happens on an approved void request.
                        if ($table === 'notifications') {
                            $this->applyResolvedNotification($data);
                        }
                    }
                });
            } catch (\Throwable $e) {
                Log::warning("Sync pull failed to apply rows for {$table}: {$e->getMessage()}");
                $errors += count($rows);
                break;
            }

            $sinceVersion = $highestVersion;
            $state->markPulled($highestVersion);

            if (! $more) {
                break;
            }
        }

        return ['pulled' => $pulled, 'errors' => $errors];
    }

    /**
     * When a void_request notification arrives approved, perform the
     * void on the tablet. Cashier already submitted the request with a
     * reason + note; the admin resolved it on their device; now the
     * tablet finishes the job.
     *
     * Idempotent: if the order is already voided, this is a no-op.
     * The notification's own row already records who resolved it and
     * when, so the audit trail is intact regardless.
     */
    private function applyResolvedNotification(array $data): void
    {
        if (($data['status'] ?? null) !== 'approved') {
            return;
        }

        if (($data['type'] ?? null) !== 'void_request') {
            return;
        }

        $orderId = $data['order_id'] ?? null;
        if (! $orderId) {
            return;
        }

        $order = \App\Models\Order::find($orderId);
        if (! $order || $order->order_status === 'voided') {
            return;
        }

        // The admin who resolved it. Fall back to the order's cashier
        // if, for some reason, resolved_by is missing — the void still
        // happens, it's just attributed to the cashier.
        $adminId = $data['resolved_by'] ?? null;

        // Restock canned drinks. Mirrors OrderController::void().
        // Food ingredients are left as-is — the next stock count will
        // surface any discrepancy, same policy as the credential flow.
        $order->loadMissing('items.menuItem.ingredients');
        $cans = 0;

        foreach ($order->items as $item) {
            $menu = $item->menuItem;
            if (! $menu || ! $menu->isCannedDrink()) {
                continue;
            }

            foreach ($menu->ingredients as $ingredient) {
                $portion = (float) $ingredient->pivot->estimate_portion;
                $restored = $portion * $item->quantity;

                \App\Models\Ingredient::where('ingredient_id', $ingredient->ingredient_id)
                    ->increment('current_stock', $restored);

                \App\Models\InventoryTransaction::create([
                    'ingredient_id'    => $ingredient->ingredient_id,
                    'user_id'          => $adminId ?? $order->cashier_id,
                    'order_id'         => $order->order_id,
                    'transaction_date' => today(),
                    'quantity'         => $restored,
                    'unit'             => $ingredient->unit,
                    'transaction_type' => 'stock_in',
                ]);
            }

            $cans += $item->quantity;
        }

        $order->update(['order_status' => 'voided']);

        // Audit lines, matching the credential-void flow's shape.
        $reason = $data['payload']['reason'] ?? 'other';
        $reasonLabels = [
            'wrong_item'   => 'Wrong item',
            'changed_mind' => 'Customer changed mind',
            'walked_away'  => 'Customer walked away',
            'duplicate'    => 'Rang up twice',
            'other'        => 'Other',
        ];
        $note = $data['payload']['note'] ?? null;

        \App\Models\AuditLog::record(
            $adminId,
            'order.voided',
            "Voided order #{$order->order_number} (₱".number_format((float) $order->total, 2).'): '
                . ($reasonLabels[$reason] ?? $reason)
                . (filled($note) ? ' — '.$note : '')
                . ' · approved remotely'
        );

        if ($cans > 0) {
            \App\Models\AuditLog::record(
                $adminId,
                'stock.restored',
                "Restored {$cans} canned ".str('drink')->plural($cans)
                    ." to stock via void of order #{$order->order_number}"
            );
        }
    }

    private function modelClassFor(string $table): ?string
    {
        return match ($table) {
            'users'                    => \App\Models\User::class,
            'ingredients'              => \App\Models\Ingredient::class,
            'menu_items'               => \App\Models\MenuItem::class,
            'toppings'                 => \App\Models\Topping::class,
            'menu_item_ingredients'    => \App\Models\MenuItemIngredient::class,
            'topping_ingredients'      => \App\Models\ToppingIngredient::class,
            'orders'                   => \App\Models\Order::class,
            'order_items'              => \App\Models\OrderItem::class,
            'order_item_toppings'      => \App\Models\OrderItemTopping::class,
            'inventory_transactions'   => \App\Models\InventoryTransaction::class,
            'stock_ins'                => \App\Models\StockIn::class,
            'stock_counts'             => \App\Models\StockCount::class,
            'audit_logs'               => \App\Models\AuditLog::class,
            'reports'                  => \App\Models\Report::class,
            'notifications'            => \App\Models\Notification::class,
            default                    => null,
        };
    }

    private function emptySummary(string $note): array
    {
        return [
            'pulled' => 0,
            'errors' => 0,
            'tables' => [],
            'note' => $note,
        ];
    }
}