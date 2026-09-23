<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate by username (no email — the users table has none).
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => 'This account has been deactivated.',
            ]);
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'These credentials do not match our records.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended($this->redirectTo($request));
    }

    /**
     * Log out and clear the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Role-based post-login destination.
     *
     *   super_admin → /system    (IT/vendor-level only)
     *   cashier     → /pos       (the counter)
     *   admin       → /dashboard (owners)
     */
    protected function redirectTo(Request $request): string
    {
        $user = $request->user();

        if (! $user) {
            return route('login');
        }

        if ($user->isSuperAdmin()) {
            return route('system.index');
        }

        if ($user->isCashier()) {
            return route('pos.index');
        }

        return route('dashboard');
    }
}