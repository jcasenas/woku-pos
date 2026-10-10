<?php

namespace App\Providers;

use App\Listeners\RecordAuthActivity;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // On production behind a TLS-terminating proxy (Clever Cloud,
        // Render, Forge, etc.), force every URL Laravel generates to use
        // HTTPS. Without this, url() / asset() / @vite emit http:// URLs
        // even when the incoming request was HTTPS, and modern browsers
        // block them as mixed content.
        //
        // This pairs with `$middleware->trustProxies(at: '*')` in
        // bootstrap/app.php — trustProxies handles the incoming request
        // scheme, forceScheme guarantees the outgoing URLs.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Event::listen(Login::class, [RecordAuthActivity::class, 'handleLogin']);
        Event::listen(Logout::class, [RecordAuthActivity::class, 'handleLogout']);
    }
}