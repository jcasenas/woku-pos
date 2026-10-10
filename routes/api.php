<?php

use App\Http\Controllers\Api\SyncController;
use App\Http\Middleware\AuthenticateSyncDevice;
use Illuminate\Support\Facades\Route;

Route::prefix('sync')->group(function () {

    Route::get('/health', [SyncController::class, 'health']);

    Route::middleware(AuthenticateSyncDevice::class)->group(function () {
        Route::post('/push', [SyncController::class, 'push']);
        Route::get('/pull', [SyncController::class, 'pull']);
    });
});