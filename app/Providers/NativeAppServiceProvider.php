<?php

namespace App\Providers;

use App\Jobs\SyncJob;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class NativeAppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! str_contains(base_path(), 'app_storage')) {
            return;
        }

        try {
            if (! User::query()->exists()) {
                Artisan::call('db:seed', ['--force' => true]);
            }
        } catch (\Throwable $e) {
            Log::error('Native bootstrap seed failed: '.$e->getMessage());
        }

        // Run sync synchronously on boot — bypasses the queue entirely.
        if (config('sync.enabled')) {
            try {
                app(\App\Services\SyncPushService::class)->run();
                app(\App\Services\SyncPullService::class)->run();
            } catch (\Throwable $e) {
                error_log('[WokuSync] boot sync failed: '.$e->getMessage());
            }
        }
    }
}