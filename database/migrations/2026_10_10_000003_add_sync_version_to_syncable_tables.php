<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `sync_version` to every syncable table, and `last_pulled_version`
 * to `sync_state`.
 *
 * The version column is the cloud's change counter. Every time the
 * cloud updates a row, `sync_version` is bumped by one. The tablet
 * remembers the highest version it has seen per table, and asks the
 * cloud for rows with a higher version.
 *
 * This is what makes pull incremental — no full-table dumps, no
 * timestamps, no clock skew issues.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = [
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
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! Schema::hasColumn($table, 'sync_version')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('sync_version')->default(0)->index();
                });
            }
        }

        if (Schema::hasTable('sync_state') && ! Schema::hasColumn('sync_state', 'last_pulled_version')) {
            Schema::table('sync_state', function (Blueprint $t) {
                $t->unsignedBigInteger('last_pulled_version')->default(0);
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'users', 'ingredients', 'menu_items', 'toppings',
            'menu_item_ingredients', 'topping_ingredients',
            'orders', 'order_items', 'order_item_toppings',
            'inventory_transactions', 'stock_ins', 'stock_counts',
            'audit_logs', 'reports', 'notifications',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'sync_version')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('sync_version');
                });
            }
        }

        if (Schema::hasTable('sync_state') && Schema::hasColumn('sync_state', 'last_pulled_version')) {
            Schema::table('sync_state', function (Blueprint $t) {
                $t->dropColumn('last_pulled_version');
            });
        }
    }
};