<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RestockController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified', 'role:admin,super_admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Ingredient management (admin only)
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventory/{ingredient}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{ingredient}/archive', [InventoryController::class, 'archive'])->name('inventory.archive');
    Route::patch('/inventory/{ingredient}/unarchive', [InventoryController::class, 'unarchive'])->name('inventory.unarchive');

    // Reports, Users routes will be added here as those screens are built
});

Route::middleware(['auth', 'verified', 'role:cashier,admin,super_admin'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

    // Restock entries (cashiers and admins)
    Route::get('/inventory/restock', [RestockController::class, 'create'])->name('inventory.restock');
    Route::post('/inventory/restock', [RestockController::class, 'store'])->name('inventory.restock.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';