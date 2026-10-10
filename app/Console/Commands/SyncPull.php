<?php

namespace App\Console\Commands;

use App\Services\SyncPullService;
use Illuminate\Console\Command;

class SyncPull extends Command
{
    protected $signature = 'sync:pull
        {--quiet-ok : Suppress output when there is nothing to pull}';

    protected $description = 'Pull cloud-side changes down to the tablet.';

    public function handle(SyncPullService $service): int
    {
        $summary = $service->run();

        if (isset($summary['note'])) {
            $this->warn($summary['note']);
            return self::SUCCESS;
        }

        $pulled = $summary['pulled'] ?? 0;
        $errors = $summary['errors'] ?? 0;

        if ($pulled === 0 && $errors === 0) {
            if (! $this->option('quiet-ok')) {
                $this->info('Nothing to pull — tablet is up to date.');
            }
            return self::SUCCESS;
        }

        $this->info("Pull complete: {$pulled} pulled, {$errors} errors.");

        foreach (($summary['tables'] ?? []) as $table => $result) {
            if ($result['pulled'] === 0 && $result['errors'] === 0) {
                continue;
            }
            $this->line(sprintf(
                '  %-24s  pulled %d  ·  errors %d',
                $table,
                $result['pulled'],
                $result['errors'],
            ));
        }

        return self::SUCCESS;
    }
}