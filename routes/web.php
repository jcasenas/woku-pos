<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestockController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// ----------------------------------------------------------------
// Admin-only business panels. Super admin does NOT reach these —
// it has its own space (see below) with System, Users, and Backups.
// ----------------------------------------------------------------
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    Route::get('/audit/orders/search', [AuditController::class, 'searchOrders'])->name('audit.orders.search');

    // Ingredient management
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventory/{ingredient}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{ingredient}/archive', [InventoryController::class, 'archive'])->name('inventory.archive');
    Route::patch('/inventory/{ingredient}/unarchive', [InventoryController::class, 'unarchive'])->name('inventory.unarchive');

    // Restock
    Route::get('/inventory/restock', [RestockController::class, 'create'])->name('inventory.restock');
    Route::post('/inventory/restock', [RestockController::class, 'store'])->name('inventory.restock.store');

    // Products
    Route::get('/inventory/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/inventory/products', [ProductController::class, 'store'])->name('products.store');
    Route::patch('/inventory/products/{menuItem}/toggle', [ProductController::class, 'toggleMenuItem'])->name('products.toggle');
    Route::put('/inventory/products/{menuItem}', [ProductController::class, 'updateProduct'])->name('products.update');
    Route::put('/inventory/products/{menuItem}/stock', [ProductController::class, 'updateStock'])->name('products.stock');
    Route::patch('/inventory/products/toppings/{topping}/toggle', [ProductController::class, 'toggleTopping'])->name('products.toppings.toggle');

    // Toppings — create and edit
    Route::post('/inventory/products/toppings', [ProductController::class, 'storeTopping'])->name('products.toppings.store');
    Route::put('/inventory/products/toppings/{topping}', [ProductController::class, 'updateTopping'])->name('products.toppings.update');
});

// ----------------------------------------------------------------
// The counter: cashiers run it day-to-day; admins can open it too
// so an owner can ring up a sale or cover a shift. Receipts stay
// cashier-only — an admin reaches any receipt from Audit instead.
// ----------------------------------------------------------------
Route::middleware(['auth', 'role:cashier,admin'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
});

Route::middleware(['auth', 'role:cashier'])->group(function () {
    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/receipts/search', [ReceiptController::class, 'search'])->name('receipts.search');
    Route::get('/receipts/print', [ReceiptController::class, 'printAll'])->name('receipts.print');
});

// ----------------------------------------------------------------
// Shared: single receipt view (admins open it from Audit) and
// Reports (cashiers only get their end-of-shift report).
// ----------------------------------------------------------------
Route::middleware(['auth', 'role:cashier,admin'])->group(function () {
    // Stock count — both roles do the physical count
    Route::get('/stock-count', [StockCountController::class, 'create'])->name('stock-count.create');
    Route::post('/stock-count', [StockCountController::class, 'store'])->name('stock-count.store');
    Route::post('/stock-count/dispose', [StockCountController::class, 'dispose'])->name('stock-count.dispose');

    Route::get('/receipts/{order}', [ReceiptController::class, 'show'])
        ->whereNumber('order')
        ->name('receipts.show');

    // Void — reachable by both roles, but requires admin credentials to
    // actually go through. See OrderController::void().
    Route::patch('/orders/{order}/void', [OrderController::class, 'void'])->name('orders.void');

    // Request-void — cashier creates a notification asking an admin to
    // approve the void remotely. The tablet performs the void when it
    // pulls the resolution. See OrderController::requestVoid().
    Route::post('/orders/{order}/request-void', [OrderController::class, 'requestVoid'])->name('orders.request-void');

    // Notifications — the bell icon and its resolve actions.
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/approve', [NotificationController::class, 'approve'])->name('approve');
        Route::post('/{notification}/deny', [NotificationController::class, 'deny'])->name('deny');
        Route::post('/{notification}/cancel', [NotificationController::class, 'cancel'])->name('cancel');
    });

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/{format}', [ReportController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx'])
        ->name('reports.export');
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
});

// ----------------------------------------------------------------
// Staff accounts and backups — reachable by admins AND super admins.
// Super admin uses this to create admin accounts for the business;
// admins use it to manage cashiers. The user list never shows
// super_admin accounts to either role — see UserController::index().
// ----------------------------------------------------------------
Route::middleware(['auth', 'role:admin,super_admin'])->group(function () {
    // Staff accounts
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');

    // Database backups
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
    Route::delete('/backups/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
});

// ----------------------------------------------------------------
// Super admin only: backend maintenance tools. No business panels,
// no POS, no inventory. Used for health checks, artisan commands,
// and audit inspection.
// ----------------------------------------------------------------
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/system', [SystemController::class, 'index'])->name('system.index');
    Route::post('/system/run/{command}', [SystemController::class, 'run'])
        ->whereIn('command', [
            'cache:clear', 'config:clear', 'config:cache',
            'route:clear', 'route:cache', 'view:clear', 'view:cache',
        ])
        ->name('system.run');
});

// ----------------------------------------------------------------
// Profile — available to every authenticated role, including
// super_admin (it needs to be able to change its own password).
// ----------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/help', [HelpController::class, 'index'])->name('help.index');
});

// ----------------------------------------------------------------
// Internal: tablet-only sync trigger. The WebView hits this on a
// 60-second JS interval so sync doesn't depend on the Android queue
// worker, which was piling up jobs and never draining them.
// No-ops on the cloud (base_path doesn't contain 'app_storage').
// ----------------------------------------------------------------
Route::middleware('auth')->post('/internal/sync-now', function () {
    if (! str_contains(base_path(), 'app_storage')) {
        return response()->noContent();
    }

    try {
        app(\App\Services\SyncPushService::class)->run();
        app(\App\Services\SyncPullService::class)->run();
    } catch (\Throwable $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }

    return response()->noContent();
})->name('internal.sync-now');

require __DIR__.'/auth.php';