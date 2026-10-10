<?php

/**
 * Sync schema — the shared contract between tablet and cloud.
 *
 * This file is loaded by BOTH sides:
 *   - On the tablet, it also holds the endpoint URL, device ID, token,
 *     and batch size.
 *   - On the cloud, it holds the FK resolution map and the row limit.
 *
 * The FK map says: for this table, these `*_sync_uuid` fields in the
 * payload map to these `*_id` columns referencing these parent tables.
 *
 * Resolution works like this, per table, for each row:
 *
 *     tablet sends:   ['order_sync_uuid' => '01HXX...', ...]
 *     cloud does:     resolve '01HXX...' -> orders.id = 5
 *                     strip `order_sync_uuid`
 *                     write row with ['order_id' => 5, ...]
 *
 * A null `*_sync_uuid` value means the FK is null on the tablet —
 * the cloud writes null and moves on. A non-null value that fails
 * to resolve means the parent hasn't landed yet — the cloud marks
 * the row `conflict` and the tablet retries it next cycle.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Cloud-side settings
    |--------------------------------------------------------------------------
    */

    // Max rows accepted per table per push request. The tablet batches
    // its unsynced rows and sends one table at a time.
    'max_rows_per_table' => 500,

    /*
    |--------------------------------------------------------------------------
    | Tablet-side settings (read on the tablet only)
    |--------------------------------------------------------------------------
    |
    | On the tablet:
    |   SYNC_ENABLED=true
    |   SYNC_ENDPOINT=https://cloud.example.com/api/sync
    |   SYNC_DEVICE_ID=tablet-1
    |   SYNC_API_TOKEN=woku_xxxxxxxxxxxxxxxxxxxxxxxx
    |
    | On the cloud, these are not read — the cloud uses the devices
    | table to authenticate incoming requests.
    */

    'enabled' => env('SYNC_ENABLED', false),
    'endpoint' => env('SYNC_ENDPOINT', ''),
    'device_id' => env('SYNC_DEVICE_ID', ''),
    'api_token' => env('SYNC_API_TOKEN', ''),
    'batch_size' => env('SYNC_BATCH_SIZE', 200),
    'timeout_seconds' => env('SYNC_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Dependency order — the tablet pushes tables in this sequence
    |--------------------------------------------------------------------------
    |
    | Parents before children. The cloud doesn't care about order, but
    | the tablet does — pushing a child row before its parent lands
    | means the parent's sync_uuid can't be resolved on the cloud.
    */

    'push_order' => [
        'users',
        'ingredients',
        'menu_items',
        'toppings',
        'menu_item_ingredients',
        'topping_ingredients',
        'orders',
        'order_items',
        'order_item_toppings',
        'inventory_transactions',
        'stock_ins',
        'stock_counts',
        'audit_logs',
        'reports',
        'notifications',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pull order — the tablet pulls tables in this sequence
    |--------------------------------------------------------------------------
    |
    | Same dependency logic as push, but a different set. The tablet
    | doesn't need the cloud's audit log or report history — those are
    | admin-side records that the tablet produces copies of, not
    | consumes. It does need everything else: reference data, orders,
    | and (in Phase 2C) notifications.
    */

    'pull_order' => [
        'users',
        'ingredients',
        'menu_items',
        'toppings',
        'menu_item_ingredients',
        'topping_ingredients',
        'orders',
        'order_items',
        'order_item_toppings',
        'inventory_transactions',
        'stock_ins',
        'stock_counts',
        'notifications',
    ],

    /*
    |--------------------------------------------------------------------------
    | FK resolution map
    |--------------------------------------------------------------------------
    |
    | For each table, a list of:
    |
    |   [
    |     'uuid_field'   => 'order_sync_uuid',   // the field the tablet sends
    |     'id_field'     => 'order_id',          // the column to write on cloud
    |     'parent_table' => 'orders',            // which parent table to resolve against
    |   ]
    |
    | The cloud reads this map, resolves the ids, and rewrites the row.
    | The tablet reads the same map to know what to flatten.
    */

    'foreign_keys' => [

        'users' => [
            // No FKs.
        ],

        'ingredients' => [
            // No FKs.
        ],

        'menu_items' => [
            // No FKs.
        ],

        'toppings' => [
            // No FKs.
        ],

        'menu_item_ingredients' => [
            ['uuid_field' => 'menu_item_sync_uuid', 'id_field' => 'menu_item_id', 'parent_table' => 'menu_items'],
            ['uuid_field' => 'ingredient_sync_uuid', 'id_field' => 'ingredient_id', 'parent_table' => 'ingredients'],
        ],

        'topping_ingredients' => [
            ['uuid_field' => 'topping_sync_uuid', 'id_field' => 'topping_id', 'parent_table' => 'toppings'],
            ['uuid_field' => 'ingredient_sync_uuid', 'id_field' => 'ingredient_id', 'parent_table' => 'ingredients'],
        ],

        'orders' => [
            ['uuid_field' => 'cashier_sync_uuid', 'id_field' => 'cashier_id', 'parent_table' => 'users'],
        ],

        'order_items' => [
            ['uuid_field' => 'order_sync_uuid', 'id_field' => 'order_id', 'parent_table' => 'orders'],
            ['uuid_field' => 'menu_item_sync_uuid', 'id_field' => 'menu_item_id', 'parent_table' => 'menu_items'],
        ],

        'order_item_toppings' => [
            ['uuid_field' => 'order_item_sync_uuid', 'id_field' => 'order_item_id', 'parent_table' => 'order_items'],
            ['uuid_field' => 'topping_sync_uuid', 'id_field' => 'topping_id', 'parent_table' => 'toppings'],
        ],

        'inventory_transactions' => [
            ['uuid_field' => 'ingredient_sync_uuid', 'id_field' => 'ingredient_id', 'parent_table' => 'ingredients'],
            ['uuid_field' => 'user_sync_uuid', 'id_field' => 'user_id', 'parent_table' => 'users'],
            // order_id is nullable — a null order_sync_uuid becomes a null order_id.
            ['uuid_field' => 'order_sync_uuid', 'id_field' => 'order_id', 'parent_table' => 'orders', 'nullable' => true],
        ],

        'stock_ins' => [
            // transaction_id is the shared PK with inventory_transactions.
            ['uuid_field' => 'transaction_sync_uuid', 'id_field' => 'transaction_id', 'parent_table' => 'inventory_transactions'],
        ],

        'stock_counts' => [
            ['uuid_field' => 'transaction_sync_uuid', 'id_field' => 'transaction_id', 'parent_table' => 'inventory_transactions'],
        ],

        'notifications' => [
            ['uuid_field' => 'order_sync_uuid',        'id_field' => 'order_id',     'parent_table' => 'orders', 'nullable' => true],
            ['uuid_field' => 'requested_by_sync_uuid', 'id_field' => 'requested_by', 'parent_table' => 'users'],
            ['uuid_field' => 'resolved_by_sync_uuid',  'id_field' => 'resolved_by',  'parent_table' => 'users', 'nullable' => true],
        ],

        'audit_logs' => [
            // user_id is nullable — a null user_sync_uuid becomes a null user_id.
            ['uuid_field' => 'user_sync_uuid', 'id_field' => 'user_id', 'parent_table' => 'users', 'nullable' => true],
        ],

        'reports' => [
            ['uuid_field' => 'generated_by_sync_uuid', 'id_field' => 'generated_by', 'parent_table' => 'users'],
        ],
    ],
];