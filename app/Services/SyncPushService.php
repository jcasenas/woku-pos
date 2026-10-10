<?php

namespace App\Services;

use App\Support\SyncSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tablet-side push worker. Reads rows where synced_at IS NULL, converts
 * foreign-key columns into `*_sync_uuid` sentinels, sends one table at
 * a time to the cloud, and marks rows synced_at on success.
 *
 * Dependency order comes from config('sync.push_order'): parents are
 * pushed before children so the cloud can resolve every FK.
 *
 * Idempotent: the cloud's upsert is keyed on sync_uuid, so a retried
 * batch never duplicates. If a row fails (conflict/error), we leave
 * synced_at = NULL and the next cycle retries it.
 */
class SyncPushService
{
    private const HTTP_TIMEOUT = 30;

    /**
     * Run one full push cycle.
     *
     * @return array{table: string, pushed: int, conflicts: int, errors: int, skipped: int}
     */
    public function run(): array
    {
        if (! config('sync.enabled')) {
            return [
                'table' => '-',
                'pushed' => 0,
                'conflicts' => 0,
                'errors' => 0,
                'skipped' => 0,
                'note' => 'Sync disabled in config.',
            ];
        }

        $endpoint = rtrim((string) config('sync.endpoint'), '/');
        $token = (string) config('sync.api_token');

        if ($endpoint === '' || $token === '') {
            return [
                'table' => '-',
                'pushed' => 0,
                'conflicts' => 0,
                'errors' => 0,
                'skipped' => 0,
                'note' => 'Sync endpoint or token missing.',
            ];
        }

        // Cheap connectivity check before doing any work.
        try {
            $health = Http::timeout(5)->get($endpoint.'/health');
            if (! $health->ok() || ! ($health->json('ok') ?? false)) {
                return [
                    'table' => '-',
                    'pushed' => 0,
                    'conflicts' => 0,
                    'errors' => 0,
                    'skipped' => 0,
                    'note' => 'Cloud health check failed.',
                ];
            }
        } catch (ConnectionException $e) {
            return [
                'table' => '-',
                'pushed' => 0,
                'conflicts' => 0,
                'errors' => 0,
                'skipped' => 0,
                'note' => 'Cloud unreachable.',
            ];
        }

        $summary = [
            'pushed' => 0,
            'conflicts' => 0,
            'errors' => 0,
            'skipped' => 0,
            'tables' => [],
        ];

        foreach (SyncSchema::pushOrder() as $table) {
            $result = $this->pushTable($table, $endpoint, $token);

            $summary['pushed'] += $result['pushed'];
            $summary['conflicts'] += $result['conflicts'];
            $summary['errors'] += $result['errors'];
            $summary['skipped'] += $result['skipped'];
            $summary['tables'][$table] = $result;
        }

        return $summary;
    }

    /**
     * Push all unsynced rows for a single table, in batches of
     * config('sync.batch_size').
     */
    private function pushTable(string $table, string $endpoint, string $token): array
    {
        $batchSize = (int) config('sync.batch_size', 200);
        $modelClass = $this->modelClassFor($table);

        if ($modelClass === null) {
            return ['pushed' => 0, 'conflicts' => 0, 'errors' => 0, 'skipped' => 0];
        }

        $pushed = 0;
        $conflicts = 0;
        $errors = 0;
        $skipped = 0;

        // Loop until there's nothing left. Each iteration pulls the next
        // batch of N unsynced rows. Because we mark rows synced as we go,
        // the next query naturally returns the next slice.
        while (true) {
            $rows = $modelClass::query()
                ->whereNull('synced_at')
                ->orderBy('created_at')
                ->limit($batchSize)
                ->get();

            if ($rows->isEmpty()) {
                break;
            }

            $payload = $this->buildPayload($table, $rows);

            try {
                $response = Http::timeout(self::HTTP_TIMEOUT)
                    ->withToken($token)
                    ->post($endpoint.'/push', [
                        'table' => $table,
                        'rows' => $payload,
                    ]);
            } catch (ConnectionException $e) {
                // Network dropped mid-batch — leave rows unsynced, bail
                // out of this table, try again next cycle.
                Log::info("Sync network failure on {$table}: {$e->getMessage()}");
                break;
            }

            if (! $response->ok()) {
                Log::warning("Sync push rejected for {$table}: HTTP {$response->status()}", [
                    'body' => $response->body(),
                ]);
                $errors += $rows->count();
                break;
            }

            $results = $response->json("results.{$table}", []);

            if (empty($results)) {
                $errors += $rows->count();
                break;
            }

            // Map sync_uuid => status so we can mark the right rows.
            $statusByUuid = [];
            foreach ($results as $r) {
                if (isset($r['sync_uuid'])) {
                    $statusByUuid[$r['sync_uuid']] = $r;
                }
            }

            $toMarkSynced = [];

            foreach ($rows as $row) {
                $uuid = $row->sync_uuid;
                $status = $statusByUuid[$uuid]['status'] ?? 'error';

                switch ($status) {
                    case 'ok':
                        $toMarkSynced[] = $uuid;
                        $pushed++;
                        break;
                    case 'conflict':
                        $conflicts++;
                        break;
                    case 'error':
                    default:
                        $errors++;
                        break;
                }
            }

            if (! empty($toMarkSynced)) {
                $modelClass::whereIn('sync_uuid', $toMarkSynced)
                    ->update(['synced_at' => now()]);
            }

            // If this batch had any conflicts or errors, don't loop
            // forever — the next cycle will retry them. Stop after
            // one pass so a permanently-stuck row doesn't block the
            // worker.
            if ($conflicts > 0 || $errors > 0) {
                break;
            }

            // If the batch was smaller than the limit, we're done with
            // this table.
            if ($rows->count() < $batchSize) {
                break;
            }
        }

        return [
            'pushed' => $pushed,
            'conflicts' => $conflicts,
            'errors' => $errors,
            'skipped' => $skipped,
        ];
    }

    /**
     * Turn a collection of rows into the JSON payload the cloud expects:
     * every foreign-key column is replaced by its parent's `sync_uuid`,
     * sent under a `*_sync_uuid` key.
     *
     * Preloads parent sync_uuid maps per batch so 200 order_items
     * referencing 20 distinct orders only do one query for the orders.
     */
    private function buildPayload(string $table, $rows): array
    {
        $fkMap = SyncSchema::foreignKeysFor($table);

        // Group all FK references by parent table.
        // $refsByParent['orders'] = [5, 7, 12, ...] (unique ids to look up)
        $refsByParent = [];
        foreach ($fkMap as $fk) {
            $refsByParent[$fk['parent_table']] = [];
        }

        foreach ($rows as $row) {
            foreach ($fkMap as $fk) {
                $idField = $fk['id_field'];
                $id = $row->{$idField} ?? null;
                if ($id !== null) {
                    $refsByParent[$fk['parent_table']][] = (int) $id;
                }
            }
        }

        // Preload parent sync_uuid maps.
        // $parentUuids['orders'][5] = '01HXX...'
        $parentUuids = [];
        foreach ($refsByParent as $parentTable => $ids) {
            $ids = array_values(array_unique($ids));
            if (empty($ids)) {
                $parentUuids[$parentTable] = [];
                continue;
            }

            $parentModelClass = $this->modelClassFor($parentTable);
            $parentPk = SyncSchema::primaryKeyFor($parentTable);

            if ($parentModelClass === null || $parentPk === null) {
                $parentUuids[$parentTable] = [];
                continue;
            }

            $parentUuids[$parentTable] = $parentModelClass::query()
                ->whereIn($parentPk, $ids)
                ->pluck('sync_uuid', $parentPk)
                ->all();
        }

        // Build payload rows.
        $payload = [];

        foreach ($rows as $row) {
            $data = $row->toArray();

            // Drop columns that are tablet-local only.
            unset($data['synced_at']);

            // Replace FK columns with *_sync_uuid sentinels.
            foreach ($fkMap as $fk) {
                $idField = $fk['id_field'];
                $uuidField = $fk['uuid_field'];
                $parentTable = $fk['parent_table'];

                $id = $row->{$idField} ?? null;

                if ($id === null) {
                    $data[$uuidField] = null;
                } else {
                    $data[$uuidField] = $parentUuids[$parentTable][$id] ?? null;
                }

                unset($data[$idField]);
            }

            $payload[] = $data;
        }

        return $payload;
    }

    /**
     * Map a table name to its Eloquent model class.
     */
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
}