<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Clever Cloud terminates TLS at its proxy and forwards requests
        // to the app as plain HTTP. Without this, Laravel sees every
        // request as HTTP and generates http:// asset URLs, which modern
        // browsers block as mixed content on an HTTPS page — the CSS/JS
        // never loads and the UI renders unstyled.
        //
        // `at: '*'` trusts the X-Forwarded-* headers from any upstream
        // proxy. Fine for a single-tenant app sitting behind one known
        // reverse proxy.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'sync.device' => \App\Http\Middleware\AuthenticateSyncDevice::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
        ]);

        // Where authenticated users get sent when they hit a guest-only
        // route (like /login). Without this, Laravel defaults to /dashboard,
        // which 403s for cashiers and super_admins. Now it's role-aware.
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
    })->create();