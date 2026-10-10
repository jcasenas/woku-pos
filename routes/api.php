<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\AuthenticateSyncDevice;
use Illuminate\Support\Facades\Route;

Route::prefix('sync')->group(function () {
    // Health — no auth, cheap, used by the tablet to test connectivity.
    Route::get('/health', [SyncController::class, 'health']);

    // Push — authenticated with a per-device bearer token.
    Route::middleware(AuthenticateSyncDevice::class)
        ->post('/push', [SyncController::class, 'push']);
});