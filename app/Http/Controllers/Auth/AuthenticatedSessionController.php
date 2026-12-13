<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login form.
     */
    public function create(): View
    {
        // Calculate remaining lock time from the session (if any)
        $lockedFor = max(0, (int) session('login_locked_until', 0) - time());

        return view('auth.login', [
            'lockedFor' => $lockedFor,
        ]);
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
     *
     * Throttling: 3 failures per (username + IP) → 1-minute lockout. The
     * counter resets on success and decays after 5 minutes of no attempts.
     * Deactivated accounts are not counted as failures — the credentials
     * were right, the account just isn't allowed in, and we don't want a
     * deactivated user hammering the form to lock out the real owner.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $key  = Str::lower($credentials['username']).'|'.$request->ip();
        $lock = 'login-lock:'.$key;

        if (RateLimiter::tooManyAttempts($lock, 1)) {
            $seconds = RateLimiter::availableIn($lock);
            session()->put('login_locked_until', time() + $seconds);

            throw ValidationException::withMessages([
                'username' => 'Too many failed attempts. Try again in '.$seconds.' seconds.',
            ]);
        }

        $user = User::where('username', $credentials['username'])->first();

        // Username doesn't exist
        if (! $user) {
            $this->failed($key, $lock);
            throw ValidationException::withMessages([
                'username' => 'Username is incorrect.',
            ]);
        }

        // Account deactivated — checked before password so a deactivated
        // user with the right password still sees the right message.
        // Deliberately not counted as a failure.
        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => 'This account has been deactivated. Contact an owner.',
            ]);
        }

        // Wrong password
        if (! Hash::check($credentials['password'], $user->password)) {
            $this->failed($key, $lock);
            throw ValidationException::withMessages([
                'password' => 'Password is incorrect.',
            ]);
        }

        // Successful login clears the failure counter and the session lock.
        RateLimiter::clear($key);
        session()->forget('login_locked_until');

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return redirect()->intended($this->redirectTo($request));
    }

    /**
     * Counts a failure. On the 3rd, starts a fresh 60s lock from that
     * moment (a plain hit() decay would run from the 1st failure) and
     * resets the failure counter so the next burst starts clean.
     */
    private function failed(string $key, string $lock): void
    {
        RateLimiter::hit($key, 300);

        if (RateLimiter::attempts($key) >= 3) {
            RateLimiter::clear($key);
            RateLimiter::hit($lock, 60);
            session()->put('login_locked_until', time() + 60);
        }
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