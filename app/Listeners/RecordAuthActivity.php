<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Laravel finds this class by itself (event discovery) and calls the method whose
 * parameter type matches the event, so there is nothing to register.
 *
 * A logout is only recorded when someone signs out (or an admin deactivates them),
 * not when a session simply times out.
 */
class RecordAuthActivity
{
    public function handleLogin(Login $event): void
    {
        AuditLog::record($event->user->getAuthIdentifier(), 'auth.login', 'Logged in');
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            AuditLog::record($event->user->getAuthIdentifier(), 'auth.logout', 'Logged out');
        }
    }
}
