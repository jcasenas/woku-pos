<?php

namespace App\Jobs;

use App\Services\SyncPullService;
use App\Services\SyncPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Runs the full sync loop (push then pull) and re-schedules itself
 * one minute later.
 *
 * This replaces the Schedule::command('sync')->everyMinute() entry in
 * routes/console.php for the mobile build — NativePHP Mobile doesn't
 * run a scheduler, but it does run a queue worker, so a self-rescheduling
 * job is the mobile-native equivalent of a cron.
 *
 * Push runs before pull so the cloud sees the tablet's latest writes
 * before the tablet absorbs whatever the admin changed. This matches
 * the ordering in the SyncRun artisan command and the design intent
 * documented in config/sync.php.
 *
 * The job never throws. Sync failures are logged and swallowed so a
 * network outage can't stall the queue or crash the app. The re-dispatch
 * happens in a finally block so the loop survives any error.
 */
class SyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Seconds between sync runs. */
    private const INTERVAL_SECONDS = 60;

    /** Don't retry on failure — the next scheduled run is the retry. */
    public int $tries = 1;

    /** Give the HTTP calls room to finish; each has a 30s timeout. */
    public int $timeout = 120;

    public function handle(SyncPushService $push, SyncPullService $pull): void
    {
        if (! config('sync.enabled')) {
            return;
        }

        try {
            $pushSummary = $push->run();
            $pullSummary = $pull->run();

            $this->logSummary($pushSummary, $pullSummary);
        } catch (\Throwable $e) {
            Log::warning('[SyncJob] sync run failed: '.$e->getMessage());
        } finally {
            // Always re-arm the loop, even after a failure. If the app is
            // closed before this runs, the chain simply stops — the next
            // app launch re-dispatches from NativeAppServiceProvider::boot().
            if (config('sync.enabled')) {
                self::dispatch()->delay(now()->addSeconds(self::INTERVAL_SECONDS));
            }
        }
    }

    /**
     * Compact one-line log entry per run. Full per-table detail is
     * already emitted by the push/pull services themselves.
     */
    private function logSummary(array $pushSummary, array $pullSummary): void
    {
        $pushed    = $pushSummary['pushed']    ?? 0;
        $conflicts = $pushSummary['conflicts'] ?? 0;
        $pushErrors = $pushSummary['errors']   ?? 0;
        $pulled    = $pullSummary['pulled']    ?? 0;
        $pullErrors = $pullSummary['errors']   ?? 0;

        $note = $pushSummary['note'] ?? $pullSummary['note'] ?? null;

        if ($note !== null) {
            // Cloud unreachable, sync disabled, endpoint missing, etc.
            Log::info("[SyncJob] skipped — {$note}");
            return;
        }

        if ($pushed === 0 && $pulled === 0 && $conflicts === 0 && $pushErrors === 0 && $pullErrors === 0) {
            // Quiet by default — a "nothing changed" run isn't news.
            return;
        }

        Log::info(sprintf(
            '[SyncJob] pushed %d, conflicts %d, push-errors %d, pulled %d, pull-errors %d',
            $pushed, $conflicts, $pushErrors, $pulled, $pullErrors,
        ));
    }
}