<?php

namespace App\Services;

use App\Support\SyncSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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
 *
 * Three safety nets that matter:
 *
 *   1. `getAttributes()` is used instead of `toArray()`. `toArray()`
 *      respects Eloquent's `$hidden`/`$visible`/`$appends`, which can
 *      silently drop NOT NULL columns (e.g. `users.password`) and
 *      cause every insert to fail. `getAttributes()` returns the raw
 *      DB columns, which is what the cloud needs.
 *
 *   2. Any row with a NULL `sync_uuid` gets one generated (and saved)
 *      before it's pushed. This backfills rows created before the
 *      sync_uuid hooks existed — including pivot rows that were
 *      attached via `attach()` and never went through the model's
 *      `creating` hook.
 *
 *   3. The tablet's primary key is stripped from the payload. The
 *      cloud assigns its own PK on insert. This is what makes the
 *      sync robust against PK collisions: two databases can drift
 *      their auto-increment counters, and the only thing that ties
 *      rows together is the ULID sync_uuid. FK resolution between
 *      parent and child rows happens on the cloud side by looking up
 *      the parent's sync_uuid — never the tablet's PK.
 */
class SyncPushService
{
    private const HTTP_TIMEOUT = 30;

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

        while (true) {
            // Order by sync_uuid (a ULID). ULIDs sort lexicographically
            // by their time component, and every syncable table has
            // sync_uuid — pivot tables don't have created_at.
            $rows = $modelClass::query()
                ->whereNull('synced_at')
                ->orderBy('sync_uuid')
                ->limit($batchSize)
                ->get();

            if ($rows->isEmpty()) {
                break;
            }

            // Backfill any missing sync_uuid values before building the
            // payload. This covers rows created before the sync hooks
            // existed, and pivot rows attached via `attach()` which
            // never fire the model's creating hook.
            $this->ensureSyncUuids($rows);

            $payload = $this->buildPayload($table, $rows);

            try {
                $response = Http::timeout(self::HTTP_TIMEOUT)
                    ->withToken($token)
                    ->post($endpoint.'/push', [
                        'table' => $table,
                        'rows' => $payload,
                    ]);
            } catch (ConnectionException $e) {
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

            $statusByUuid = [];
            foreach ($results as $r) {
                if (isset($r['sync_uuid'])) {
                    $statusByUuid[$r['sync_uuid']] = $r;
                }
            }

            // Print the first few error/conflict details to the log so
            // debugging is possible without opening tinker.
            $shownDetails = 0;
            foreach ($results as $r) {
                $status = $r['status'] ?? 'unknown';
                if ($status === 'error' || $status === 'conflict') {
                    if ($shownDetails < 3) {
                        Log::warning("[sync] {$table}: {$status} — ".($r['detail'] ?? '(no detail)'));
                        $shownDetails++;
                    }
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

            if ($conflicts > 0 || $errors > 0) {
                break;
            }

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
     * Persist a freshly-generated sync_uuid on any row that doesn't
     * have one yet. This is the lazy backfill — it makes old rows
     * sync-eligible without needing a one-off migration or a wipe.
     */
    private function ensureSyncUuids($rows): void
    {
        foreach ($rows as $row) {
            if (empty($row->sync_uuid)) {
                $uuid = (string) Str::ulid();
                $row->sync_uuid = $uuid;
                $row->saveQuietly();
            }
        }
    }

    /**
     * Turn a collection of rows into the JSON payload the cloud expects:
     *
     *   1. Strip the tablet's primary key. The cloud assigns its own.
     *   2. Replace every foreign-key column with its parent's sync_uuid
     *      under a `*_sync_uuid` key. The cloud resolves those to its
     *      own PKs before insert.
     *   3. Drop `synced_at` (tablet-local marker, meaningless on cloud).
     *
     * Preloads parent sync_uuid maps per batch so 200 order_items
     * referencing 20 distinct orders only do one query for the orders.
     */
    private function buildPayload(string $table, $rows): array
    {
        $fkMap = SyncSchema::foreignKeysFor($table);
        $pkField = SyncSchema::primaryKeyFor($table);

        // Group all FK references by parent table.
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
            // getAttributes() returns the raw DB columns, ignoring
            // Eloquent's $hidden/$visible/$appends. toArray() would
            // silently drop hidden columns (e.g. users.password) and
            // cause the cloud to reject every row.
            $data = $row->getAttributes();

            // Strip tablet-local and cloud-owned columns.
            unset($data['synced_at']);

            // Strip the tablet's primary key. The cloud assigns its own
            // auto-increment value on insert. Rows are matched across
            // the two databases by sync_uuid alone — never by PK — so
            // the PK has no meaning on the cloud side.
            if ($pkField !== null) {
                unset($data[$pkField]);
            }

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
            'notifications'            => \App\Models\Notification::class,
            default                    => null,
        };
    }
}