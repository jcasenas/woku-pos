<?php

namespace App\Console\Commands;

use App\Jobs\SyncJob;
use Illuminate\Console\Command;

/**
 * Fire a single sync immediately, bypassing the 60-second wait.
 *
 * This is a debugging / manual-trigger tool. The automatic loop is
 * driven by SyncJob's self-reschedule, not by this command.
 */
class SyncNowCommand extends Command
{
    protected $signature = 'sync:now';

    protected $description = 'Dispatch a sync job immediately (does not wait for the next scheduled tick).';

    public function handle(): int
    {
        SyncJob::dispatch();

        $this->info('SyncJob dispatched.');

        return self::SUCCESS;
    }
}