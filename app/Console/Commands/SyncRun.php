<?php

namespace App\Console\Commands;

use App\Services\SyncPullService;
use App\Services\SyncPushService;
use Illuminate\Console\Command;

/**
 * Runs the full sync loop: push first, then pull. Push first so the
 * cloud has the tablet's latest writes before the tablet receives
 * whatever the admin changed. This ordering matches the intent that
 * the tablet is the day-to-day source of truth for sales, and the
 * cloud is the source of truth for catalog and price edits.
 */
class SyncRun extends Command
{
    protected $signature = 'sync';

    protected $description = 'Push tablet changes up, then pull cloud changes down.';

    public function handle(SyncPushService $push, SyncPullService $pull): int
    {
        $this->line('Pushing…');
        $pushSummary = $push->run();

        if (isset($pushSummary['note'])) {
            $this->warn('Push skipped: '.$pushSummary['note']);
        } else {
            $this->line(sprintf(
                '  pushed %d, conflicts %d, errors %d',
                $pushSummary['pushed'] ?? 0,
                $pushSummary['conflicts'] ?? 0,
                $pushSummary['errors'] ?? 0,
            ));
        }

        $this->newLine();

        $this->line('Pulling…');
        $pullSummary = $pull->run();

        if (isset($pullSummary['note'])) {
            $this->warn('Pull skipped: '.$pullSummary['note']);
        } else {
            $this->line(sprintf(
                '  pulled %d, errors %d',
                $pullSummary['pulled'] ?? 0,
                $pullSummary['errors'] ?? 0,
            ));
        }

        return self::SUCCESS;
    }
}