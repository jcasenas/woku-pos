<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run the full sync loop (push then pull) every minute while the app
// is running. The worker fails fast if the network is down — nothing
// is lost, the next tick retries. NativePHP's background queue will
// eventually own this schedule on the tablet; for now, `php artisan
// schedule:work` in a dev terminal simulates it.
Schedule::command('sync')->everyMinute();