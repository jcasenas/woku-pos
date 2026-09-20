<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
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

    // Products: switch what shows on the POS and see how many can be made from stock
    Route::get('/inventory/products', [ProductController::class, 'index'])->name('products.index');
    Route::patch('/inventory/products/{menuItem}/toggle', [ProductController::class, 'toggleMenuItem'])->name('products.toggle');
    Route::put('/inventory/products/{menuItem}/stock', [ProductController::class, 'updateStock'])->name('products.stock');
    Route::patch('/inventory/products/toppings/{topping}/toggle', [ProductController::class, 'toggleTopping'])->name('products.toppings.toggle');

    // Users routes will be added here as that screen is built
});

Route::middleware(['auth', 'verified', 'role:cashier,admin,super_admin'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

    // Receipts (cashiers only see their own orders; enforced in the controller)
    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/receipts/{order}', [ReceiptController::class, 'show'])->name('receipts.show');

    // Restock entries (cashiers and admins)
    Route::get('/inventory/restock', [RestockController::class, 'create'])->name('inventory.restock');
    Route::post('/inventory/restock', [RestockController::class, 'store'])->name('inventory.restock.store');

    // Reports (cashiers are limited to their own end-of-shift report inside the controller)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/{format}', [ReportController::class, 'export'])->name('reports.export')->whereIn('format', ['pdf', 'xlsx']);
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
