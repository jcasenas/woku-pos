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