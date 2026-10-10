<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exceptions\SyncResolutionException;
use App\Models\AuditLog;
use App\Models\Ingredient;
use App\Models\InventoryTransaction;
use App\Models\MenuItem;
use App\Models\MenuItemIngredient;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemTopping;
use App\Models\Report;
use App\Models\StockCount;
use App\Models\StockIn;
use App\Models\Topping;
use App\Models\ToppingIngredient;
use App\Models\User;
use App\Support\SyncSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Cloud-side sync endpoints.
 *
 *   GET  /api/sync/health  — no auth, cheap connectivity check
 *   POST /api/sync/push    — bearer auth, receives one table's batch,
 *                            resolves FKs via sync_uuid, upserts
 *                            idempotently, returns per-row statuses.
 *   GET  /api/sync/pull    — bearer auth, returns rows above a
 *                            sync_version the tablet already has.
 *
 * Idempotency: every syncable row carries a ULID `sync_uuid`. The
 * cloud's unique index on that column means a retried row is caught
 * by the DB, not duplicated.
 *
 * FK resolution: the tablet sends `*_sync_uuid` fields in place of
 * foreign keys. This controller resolves each one to the local id by
 * looking up the parent's sync_uuid, then strips the sentinel field
 * before insert. A missing parent marks the row `conflict` — the
 * tablet retries it next cycle.
 */
class SyncController extends Controller
{
    /**
     * Model class per syncable table. Used to get the table name and
     * instantiate fresh instances for inserts.
     */
    private const MODEL_MAP = [
        'users'                    => User::class,
        'ingredients'              => Ingredient::class,
        'menu_items'               => MenuItem::class,
        'toppings'                 => Topping::class,
        'menu_item_ingredients'    => MenuItemIngredient::class,
        'topping_ingredients'      => ToppingIngredient::class,
        'orders'                   => Order::class,
        'order_items'              => OrderItem::class,
        'order_item_toppings'      => OrderItemTopping::class,
        'inventory_transactions'   => InventoryTransaction::class,
        'stock_ins'                => StockIn::class,
        'stock_counts'             => StockCount::class,
        'audit_logs'               => AuditLog::class,
        'reports'                  => Report::class,
        'notifications'            => Notification::class,
    ];

    public function health(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function push(Request $request): JsonResponse
    {
        $table = $request->input('table');
        $rows = $request->input('rows', []);

        if (! is_string($table) || ! isset(self::MODEL_MAP[$table])) {
            return response()->json([
                'error' => "Unknown table '{$table}'.",
            ], 422);
        }

        if (! is_array($rows) || empty($rows)) {
            return response()->json(['error' => 'No rows provided.'], 422);
        }

        $max = (int) config('sync.max_rows_per_table', 500);
        if (count($rows) > $max) {
            return response()->json([
                'error' => "Too many rows (".count($rows)."). Max per request is {$max}.",
            ], 413);
        }

        $model = new (self::MODEL_MAP[$table]);
        $dbTable = $model->getTable();

        $results = [];

        foreach ($rows as $index => $row) {
            $syncUuid = $row['sync_uuid'] ?? null;

            if (! is_string($syncUuid) || $syncUuid === '') {
                $results[] = [
                    'index' => $index,
                    'sync_uuid' => null,
                    'status' => 'error',
                    'detail' => 'Row is missing sync_uuid.',
                ];
                continue;
            }

            try {
                $prepared = $this->prepareRow($table, $row);

                DB::table($dbTable)->updateOrInsert(
                    ['sync_uuid' => $syncUuid],
                    $prepared,
                );

                $results[] = [
                    'sync_uuid' => $syncUuid,
                    'status' => 'ok',
                ];
            } catch (SyncResolutionException $e) {
                // Parent missing — conflict, retry next cycle.
                $results[] = [
                    'sync_uuid' => $syncUuid,
                    'status' => 'conflict',
                    'detail' => $e->getMessage(),
                ];
            } catch (\Throwable $e) {
                Log::warning("Sync push failed for {$table}/{$syncUuid}", [
                    'error' => $e->getMessage(),
                ]);

                $results[] = [
                    'sync_uuid' => $syncUuid,
                    'status' => 'error',
                    'detail' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'results' => [
                $table => $results,
            ],
        ]);
    }

    /**
     * Pull rows the tablet hasn't seen. Returns up to `max_rows_per_table`
     * rows per request, ordered by sync_version ascending, so the tablet
     * can advance its high-water mark deterministically.
     *
     *   GET /api/sync/pull?table=menu_items&since_version=42
     *
     * Response:
     *   {
     *     "table": "menu_items",
     *     "rows": [ {...}, {...} ],
     *     "highest_version": 45,
     *     "more": false
     *   }
     *
     * `more: true` means there are more rows above `highest_version` —
     * the tablet should call again with `since_version` bumped to
     * `highest_version`. Otherwise the tablet advances its local mark
     * to `highest_version` and moves to the next table.
     */
    public function pull(Request $request): JsonResponse
    {
        $table = $request->query('table');
        $sinceVersion = (int) $request->query('since_version', 0);

        if (! is_string($table) || ! isset(self::MODEL_MAP[$table])) {
            return response()->json([
                'error' => "Unknown table '{$table}'.",
            ], 422);
        }

        $model = new (self::MODEL_MAP[$table]);
        $dbTable = $model->getTable();

        if (! Schema::hasColumn($dbTable, 'sync_version')) {
            return response()->json([
                'table' => $table,
                'rows' => [],
                'highest_version' => $sinceVersion,
                'more' => false,
            ]);
        }

        $limit = (int) config('sync.max_rows_per_table', 500);

        $rows = DB::table($dbTable)
            ->where('sync_version', '>', $sinceVersion)
            ->orderBy('sync_version')
            ->limit($limit + 1)   // fetch one extra to detect "more"
            ->get();

        $more = $rows->count() > $limit;
        if ($more) {
            $rows = $rows->take($limit);
        }

        $highestVersion = $rows->max('sync_version') ?? $sinceVersion;

        return response()->json([
            'table' => $table,
            'rows' => $rows->values(),
            'highest_version' => (int) $highestVersion,
            'more' => $more,
        ]);
    }

    /**
     * Sanitize a tablet-supplied row: resolve every `*_sync_uuid` field
     * to its local id, strip the sentinel, drop the tablet's `synced_at`.
     *
     * @throws SyncResolutionException if a non-nullable FK can't be resolved.
     */
    private function prepareRow(string $table, array $row): array
    {
        // Drop fields the cloud owns.
        unset($row['synced_at']);

        $fkMap = SyncSchema::foreignKeysFor($table);

        foreach ($fkMap as $fk) {
            $uuidField = $fk['uuid_field'];
            $idField = $fk['id_field'];
            $parentTable = $fk['parent_table'];
            $nullable = $fk['nullable'] ?? false;

            if (! array_key_exists($uuidField, $row)) {
                // The tablet didn't send the sentinel — nothing to resolve.
                // If the id field is still present, that's a schema drift;
                // let the DB complain.
                continue;
            }

            $parentUuid = $row[$uuidField];
            unset($row[$uuidField]);

            if ($parentUuid === null || $parentUuid === '') {
                if (! $nullable) {
                    throw new SyncResolutionException(
                        "Missing {$uuidField} — {$table}.{$idField} is not nullable."
                    );
                }
                $row[$idField] = null;
                continue;
            }

            $parentId = $this->resolveParentId($parentTable, $parentUuid);

            if ($parentId === null) {
                throw new SyncResolutionException(
                    "Could not resolve {$uuidField}={$parentUuid} in {$parentTable}."
                );
            }

            $row[$idField] = $parentId;
        }

        return $row;
    }

    /**
     * Resolve a parent sync_uuid to its local id. Cached per request
     * so 200 rows referencing the same cashier hit the DB once.
     */
    private function resolveParentId(string $parentTable, string $parentUuid): ?int
    {
        static $cache = [];

        $key = "{$parentTable}:{$parentUuid}";

        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        if (! isset(self::MODEL_MAP[$parentTable])) {
            $cache[$key] = null;
            return null;
        }

        $parentModel = new (self::MODEL_MAP[$parentTable]);
        $pk = SyncSchema::primaryKeyFor($parentTable);

        if ($pk === null) {
            $cache[$key] = null;
            return null;
        }

        $id = DB::table($parentModel->getTable())
            ->where('sync_uuid', $parentUuid)
            ->value($pk);

        $cache[$key] = $id !== null ? (int) $id : null;

        return $cache[$key];
    }
}