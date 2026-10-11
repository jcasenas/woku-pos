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

        // Ensure the schema exists before anything touches the DB. NativePHP
        // *should* have run migrations already, but if the DB path changed
        // (e.g. persisted_data vs laravel/database), migrations may not have
        // run against the new file. Running them here is idempotent.
        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            error_log('[WokuPOS] migrate failed: '.$e->getMessage());
            return;   // don't try to seed or queue against a broken DB
        }

        try {
            if (! User::query()->exists()) {
                Artisan::call('db:seed', ['--force' => true]);
            }
        } catch (\Throwable $e) {
            error_log('[WokuPOS] seed failed: '.$e->getMessage());
        }

        // Dispatch the sync loop only if the queue table exists. If for any
        // reason migrations failed, we don't want to crash the app on boot.
        try {
            if (config('sync.enabled') && Schema::hasTable('jobs')) {
                SyncJob::dispatch();
            }
        } catch (\Throwable $e) {
            error_log('[WokuPOS] sync dispatch failed: '.$e->getMessage());
        }
    }
}