<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Landing page for the super_admin (IT/vendor-level) account.
 *
 * Deliberately minimal. Super admin is for backend maintenance and
 * emergency access, not day-to-day operations. This controller only
 * exposes read-only diagnostics and a small set of safe artisan
 * commands wrapped in confirmations.
 *
 * Everything here is guarded by the `role:super_admin` middleware on
 * the route group, so a regular admin can't reach any of it.
 */
class SystemController extends Controller
{
    public function index(): View
    {
        return view('system.index', [
            'app' => $this->appInfo(),
            'health' => $this->healthChecks(),
            'database' => $this->databaseStats(),
            'storage' => $this->storageStats(),
            'sync' => $this->syncStats(),
            'recentAudit' => AuditLog::with('user')
                ->latest('id')
                ->limit(15)
                ->get(),
        ]);
    }

    /**
     * Runs one of a small set of allowed artisan commands. The command
     * name is checked against an allowlist — anything not on the list is
     * rejected. This is the whole point of the "danger zone" buttons.
     */
    public function run(string $command): RedirectResponse
    {
        $allowed = [
            'cache:clear',
            'config:clear',
            'config:cache',
            'route:clear',
            'route:cache',
            'view:clear',
            'view:cache',
        ];

        abort_unless(in_array($command, $allowed, true), 403, 'That command is not permitted here.');

        try {
            Artisan::call($command);
            $output = trim(Artisan::output());
        } catch (\Throwable $e) {
            return back()->withErrors(['command' => "Failed: {$e->getMessage()}"]);
        }

        AuditLog::record(
            auth()->id(),
            'system.command',
            "Ran `php artisan {$command}` from the system panel".($output !== '' ? ': '.$output : ''),
        );

        return back()->with('status', "Ran `php artisan {$command}`.");
    }

    /**
     * @return array<string, mixed>
     */
    private function appInfo(): array
    {
        return [
            'name' => config('app.name'),
            'env' => config('app.env'),
            'debug' => config('app.debug'),
            'timezone' => config('app.timezone'),
            'url' => config('app.url'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'db_driver' => config('database.default'),
            'cache_driver' => config('cache.default'),
            'queue_driver' => config('queue.default'),
            'session_driver' => config('session.driver'),
        ];
    }

    /**
     * @return array<int, array{label: string, ok: bool, detail: string}>
     */
    private function healthChecks(): array
    {
        return [
            $this->check('Database reachable', function () {
                DB::connection()->getPdo();
                return true;
            }),
            $this->check('Storage writable', function () {
                $path = storage_path('app/.health');
                file_put_contents($path, 'ok');
                @unlink($path);
                return true;
            }),
            $this->check('Cache writable', function () {
                Cache::put('health', 'ok', 5);
                return Cache::get('health') === 'ok';
            }),
            $this->check('Queue is sync', function () {
                return config('queue.default') === 'sync';
            }, 'The queue driver is ' . config('queue.default')),
        ];
    }

    private function check(string $label, callable $fn, ?string $detailOnFail = null): array
    {
        try {
            $ok = (bool) $fn();
            return [
                'label' => $label,
                'ok' => $ok,
                'detail' => $ok ? '' : ($detailOnFail ?? 'Failed'),
            ];
        } catch (\Throwable $e) {
            return [
                'label' => $label,
                'ok' => false,
                'detail' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseStats(): array
    {
        try {
            $tables = [
                'users' => User::count(),
                'orders' => DB::table('orders')->count(),
                'order_items' => DB::table('order_items')->count(),
                'ingredients' => DB::table('ingredients')->count(),
                'menu_items' => DB::table('menu_items')->count(),
                'inventory_transactions' => DB::table('inventory_transactions')->count(),
                'audit_logs' => DB::table('audit_logs')->count(),
            ];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }

        return ['tables' => $tables];
    }

    /**
     * @return array<string, mixed>
     */
    private function storageStats(): array
    {
        $disk = config('filesystems.default');

        try {
            $usage = Storage::disk($disk)->allFiles();

            return [
                'disk' => $disk,
                'files' => count($usage),
                'app_path' => storage_path('app'),
                'log_size' => file_exists(storage_path('logs/laravel.log'))
                    ? filesize(storage_path('logs/laravel.log'))
                    : 0,
            ];
        } catch (\Throwable $e) {
            return [
                'disk' => $disk,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function syncStats(): array
    {
        try {
            return [
                'devices' => Device::count(),
                'active_devices' => Device::where('is_active', true)->count(),
                'pending_notifications' => DB::table('notifications')->where('status', 'pending')->count(),
                'unsynced_users' => DB::table('users')->whereNull('synced_at')->count(),
                'unsynced_orders' => DB::table('orders')->whereNull('synced_at')->count(),
            ];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }
}