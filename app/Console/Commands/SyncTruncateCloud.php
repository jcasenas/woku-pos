<?php

namespace App\Console\Commands;

use App\Support\SyncSchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Truncate every syncable table on the cloud. Used once before the
 * first real push, to make sure the cloud starts empty. The tablet
 * is the source of truth, and every row lands there for the first
 * time via sync.
 *
 * Preserves:
 *   - `devices` — the tablet's token, don't wipe it
 *   - `migrations` — Laravel's migration bookkeeping
 *
 * Does NOT preserve anything else.
 */
class SyncTruncateCloud extends Command
{
    protected $signature = 'sync:truncate-cloud
        {--force : Skip the confirmation prompt}';

    protected $description = 'Truncate every syncable table on the cloud (for first-time setup).';

    public function handle(): int
    {
        if (! $this->option('force')) {
            if (! $this->confirm('This will DELETE every row in every syncable table. Continue?')) {
                return self::SUCCESS;
            }
        }

        // Reverse dependency order so FK constraints don't block us.
        // Children first, parents last.
        $tables = array_reverse(SyncSchema::pushOrder());

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                $this->line("  {$table}: skipped (doesn't exist)");
                continue;
            }

            DB::table($table)->truncate();
            $this->line("  {$table}: truncated");
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->info('Cloud sync tables truncated. Ready for first push.');

        return self::SUCCESS;
    }
}