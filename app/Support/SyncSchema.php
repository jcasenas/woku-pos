<?php

namespace App\Support;

/**
 * Reads the sync schema from config/sync.php. Used by both the tablet
 * (to flatten rows into uuid-shaped payloads) and the cloud (to
 * resolve uuid-shaped payloads back into foreign keys).
 *
 * Wrapping the config in a class means we can add helpers later —
 * e.g. resolving a table's primary key column name — without
 * scattering config() calls through the codebase.
 */
class SyncSchema
{
    /**
     * @return string[]
     */
    public static function pushOrder(): array
    {
        return config('sync.push_order', []);
    }

    /**
     * @return array<int, array{uuid_field: string, id_field: string, parent_table: string, nullable?: bool}>
     */
    public static function foreignKeysFor(string $table): array
    {
        return config("sync.foreign_keys.{$table}", []);
    }

    /**
     * Return the list of tables that sync, in push order.
     *
     * @return string[]
     */
    public static function tables(): array
    {
        return self::pushOrder();
    }

    /**
     * True if the given table is in the sync set.
     */
    public static function isSyncable(string $table): bool
    {
        return in_array($table, self::pushOrder(), true);
    }

    /**
     * The primary key column name for a table, in the tablet's schema.
     * Every syncable table uses a convention:
     *   - `users` → `user_id`
     *   - `orders` → `order_id`
     *   - `menu_item_ingredients` → `menu_item_ingredient_id`
     *   etc.
     *
     * This is only used for the diagnostic output of the push worker —
     * the sync itself doesn't need to know.
     */
    public static function primaryKeyFor(string $table): ?string
    {
        // A small map is cleaner than trying to derive it from the
        // table name — some tables don't follow the strict pattern.
        return match ($table) {
            'users'                    => 'user_id',
            'ingredients'              => 'ingredient_id',
            'menu_items'               => 'menu_item_id',
            'toppings'                 => 'topping_id',
            'menu_item_ingredients'    => 'menu_item_ingredient_id',
            'topping_ingredients'      => 'topping_ingredient_id',
            'orders'                   => 'order_id',
            'order_items'              => 'order_item_id',
            'order_item_toppings'      => 'order_item_topping_id',
            'inventory_transactions'   => 'transaction_id',
            'stock_ins'                => 'transaction_id',
            'stock_counts'             => 'transaction_id',
            'notifications'            => 'notification_id',
            'audit_logs'               => 'id',
            'reports'                  => 'id',
            default                    => null,
        };
    }
}