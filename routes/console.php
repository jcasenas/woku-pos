<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The sync loop is not driven by the scheduler anymore. On the tablet,
// it's triggered by two things:
//
//   1. NativeAppServiceProvider::boot() runs a full sync cycle on
//      every app launch.
//   2. A 60-second JS interval in resources/js/app.js POSTs to
//      /internal/sync-now while the WebView is open.
//
// Both call SyncPushService + SyncPullService directly, bypassing the
// queue worker entirely. The Android queue worker was piling jobs into
// the `jobs` table faster than it could drain them, which is why this
// approach was abandoned.