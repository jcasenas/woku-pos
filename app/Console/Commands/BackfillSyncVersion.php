<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off backfill: bump sync_version from 0 to 1 on any row that
 * was created before BumpsSyncVersion started setting version=1 on
 * create. Without this, those rows are invisible to any client
 * whose last_pulled_version is 0 (which is every freshly-installed
 * client), because the pull query is `sync_version > 0`.
 */
class BackfillSyncVersion extends Command
{
    protected $signature = 'sync:backfill-version';

    protected $description = 'Set sync_version = 1 on any syncable row currently at 0';

    public function handle(): int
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
            'notifications',
            'audit_logs',
            'reports',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'sync_version')) {
                continue;
            }

            $updated = DB::table($table)
                ->where('sync_version', 0)
                ->update(['sync_version' => 1]);

            if ($updated > 0) {
                $this->line("  {$table}: updated {$updated} row(s)");
            }
        }

        $this->info('Backfill complete.');

        return self::SUCCESS;
    }
}