<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'sync.device' => \App\Http\Middleware\AuthenticateSyncDevice::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
        ]);

        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();

            if (! $user) {
                return route('login');
            }

            return match ($user->role) {
                'super_admin' => route('system.index'),
                'cashier'     => route('pos.index'),
                default       => route('dashboard'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();

// PaaS platforms (Clever Cloud, Heroku, etc.) often ship a read-only
// application directory. Route writable Laravel paths to /tmp, which
// is always writable. Locally, APP_STORAGE is unset and Laravel uses
// the standard storage/ directory.
if ($storage = env('APP_STORAGE')) {
    $app->useStoragePath($storage);

    // A fresh deploy has an empty /tmp, so the writable subdirectories
    // need to be created. Laravel writes into them but doesn't create
    // them itself.
    foreach ([
        'app',
        'framework',
        'framework/views',
        'framework/cache',
        'framework/cache/data',
        'framework/sessions',
        'logs',
    ] as $sub) {
        $path = $storage.'/'.$sub;
        if (! is_dir($path)) {
            @mkdir($path, 0755, true);
        }
    }
}

return $app;