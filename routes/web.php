<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestockController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Owners (admin) and the super admin. Admins do not use the POS.
Route::middleware(['auth', 'verified', 'role:admin,super_admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Audit: orders by cashier, logins, and what people did
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

    // Ingredient management
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventory/{ingredient}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{ingredient}/archive', [InventoryController::class, 'archive'])->name('inventory.archive');
    Route::patch('/inventory/{ingredient}/unarchive', [InventoryController::class, 'unarchive'])->name('inventory.unarchive');

    // Restock (reached from Inventory, admins only)
    Route::get('/inventory/restock', [RestockController::class, 'create'])->name('inventory.restock');
    Route::post('/inventory/restock', [RestockController::class, 'store'])->name('inventory.restock.store');

    // Products: add products, edit prices, switch what shows on the POS, see how many can be made
    Route::get('/inventory/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/inventory/products', [ProductController::class, 'store'])->name('products.store');
    Route::patch('/inventory/products/{menuItem}/toggle', [ProductController::class, 'toggleMenuItem'])->name('products.toggle');
    Route::put('/inventory/products/{menuItem}/price', [ProductController::class, 'updatePrice'])->name('products.price');
    Route::put('/inventory/products/{menuItem}/stock', [ProductController::class, 'updateStock'])->name('products.stock');
    Route::patch('/inventory/products/toppings/{topping}/toggle', [ProductController::class, 'toggleTopping'])->name('products.toppings.toggle');

    // Staff accounts (what each role may manage is decided in UserManager)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
});

// The counter: POS and the cashier's own receipts
Route::middleware(['auth', 'verified', 'role:cashier,super_admin'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/receipts/print', [ReceiptController::class, 'printAll'])->name('receipts.print');
});

// Shared: one receipt (admins open it from Audit) and Reports (cashiers only get their end-of-shift report)
Route::middleware(['auth', 'verified', 'role:cashier,admin,super_admin'])->group(function () {
    Route::get('/receipts/{order}', [ReceiptController::class, 'show'])->whereNumber('order')->name('receipts.show');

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
