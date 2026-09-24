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
     *
     * Errors are split by cause so the user gets an actionable message:
     *   - unknown username      → "Username is incorrect."
     *   - wrong password        → "Password is incorrect."
     *   - deactivated account   → "This account has been deactivated. Contact an owner."
     *
     * The trade-off is that this reveals which part of the credentials
     * failed, which technically enables username enumeration. For an
     * internal POS on a trusted LAN, the improved UX is worth it. If this
     * ever becomes public-facing, collapse these back into a single
     * generic message.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $credentials['username'])->first();

        // Username doesn't exist
        if (! $user) {
            throw ValidationException::withMessages([
                'username' => 'Username is incorrect.',
            ]);
        }

        // Account deactivated — checked before password so a deactivated
        // user with the right password still sees the right message.
        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => 'This account has been deactivated. Contact an owner.',
            ]);
        }

        // Wrong password
        if (! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password is incorrect.',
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