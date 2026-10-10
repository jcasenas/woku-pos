<?php

namespace App\Console\Commands;

use App\Services\SyncPushService;
use Illuminate\Console\Command;

class SyncPush extends Command
{
    protected $signature = 'sync:push
        {--quiet-ok : Suppress output when there is nothing to push}';

    protected $description = 'Push unsynced tablet rows to the cloud.';

    public function handle(SyncPushService $service): int
    {
        $summary = $service->run();

        if (isset($summary['note'])) {
            // Aborted early — endpoint missing, cloud unreachable, etc.
            $this->warn($summary['note']);
            return self::SUCCESS;
        }

        $pushed = $summary['pushed'] ?? 0;
        $conflicts = $summary['conflicts'] ?? 0;
        $errors = $summary['errors'] ?? 0;

        if ($pushed === 0 && $conflicts === 0 && $errors === 0) {
            if (! $this->option('quiet-ok')) {
                $this->info('Nothing to push — every table is up to date.');
            }
            return self::SUCCESS;
        }

        $this->info("Sync complete: {$pushed} pushed, {$conflicts} conflicts, {$errors} errors.");

        foreach (($summary['tables'] ?? []) as $table => $result) {
            if ($result['pushed'] === 0 && $result['conflicts'] === 0 && $result['errors'] === 0) {
                continue;
            }

            $this->line(sprintf(
                '  %-24s  pushed %d  ·  conflicts %d  ·  errors %d',
                $table,
                $result['pushed'],
                $result['conflicts'],
                $result['errors'],
            ));
        }

        return self::SUCCESS;
    }
}