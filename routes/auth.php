<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

/*
 * Breeze scaffolding stripped down to what this app actually uses:
 *
 *  - Registration:     removed. Only admins create staff (Users module).
 *  - Email verification: removed. No email column on users.
 *  - Password reset:   removed. No email. Admins reset via UserController.
 *  - Confirm password: removed. Unnecessary for a 6-account POS.
 */

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});