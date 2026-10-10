<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The scheduled sync loop is desktop/server-only. On the tablet, the
// sync loop is driven by App\Jobs\SyncJob, which re-dispatches itself
// every minute and is started by NativeAppServiceProvider::boot().
//
// Keep this schedule active for local development and for the cloud
// (where it's a no-op anyway — sync is a tablet concern), so that
// `php artisan schedule:work` still simulates the tablet's behaviour
// during development.
if (! app()->runningUnitTests()) {
    Schedule::command('sync')->everyMinute();
}