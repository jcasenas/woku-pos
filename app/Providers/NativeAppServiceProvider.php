<?php

namespace App\Providers;

use App\Jobs\SyncJob;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/**
 * NativePHP Mobile bootstrap.
 *
 * NativePHP Mobile automatically creates the SQLite database and runs
 * pending migrations on every app start, so by the time boot() runs the
 * schema is guaranteed to exist. That leaves two things to do here:
 *
 *   1. Seed the database on first launch only.
 *   2. Kick off the sync loop.
 *
 * There is no Window to open on mobile — the app itself is the window.
 * This class deliberately does NOT implement ProvidesPhpIni (Desktop-only)
 * and does NOT use Native\Desktop\Facades\Window.
 *
 * This provider also runs on the cloud (same git repo, same Laravel app),
 * so every branch below is guarded to no-op there. The cloud is the sync
 * server, not a sync client, and must never run the tablet bootstrap.
 */
class NativeAppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The mobile package is a require-dev dependency, so the cloud
        // doesn't have it. If the class isn't loaded, this is the cloud
        // (or a plain web context) — do nothing.
        if (! class_exists(\Native\Mobile\NativeServiceProvider::class)) {
            return;
        }

        // First-launch seed. Runs the full DatabaseSeeder on the tablet
        // only — the cloud has its own seeding via CC_POST_BUILD_HOOK.
        try {
            if (! User::query()->exists()) {
                Artisan::call('db:seed', ['--force' => true]);
            }
        } catch (\Throwable $e) {
            // Never let a seeding failure prevent the app from opening.
            // The user can still log in if seed data already exists, and
            // the failure will be visible in the log.
            Log::error('Native bootstrap seed failed: '.$e->getMessage());
        }

        // Start the sync loop. SyncJob re-dispatches itself every minute,
        // so this single dispatch is enough to keep it running for the
        // lifetime of the app (as long as the queue worker is alive, which
        // NativePHP Mobile starts automatically when QUEUE_CONNECTION is
        // set to database).
        if (config('sync.enabled')) {
            SyncJob::dispatch();
        }
    }
}