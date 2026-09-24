<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the authenticated user's password.
     *
     * Hashing is handled by the 'hashed' cast on the User model — assign
     * plaintext and Eloquent hashes it.
     *
     * Cashiers cannot change their own password. Only an admin (or lead
     * admin) resets a cashier's password via the Users page. Enforced here
     * even though the view hides the form for cashiers.
     */
    public function update(Request $request): RedirectResponse
    {
        abort_if($request->user()->isCashier(), 403, 'Only an owner can change your password.');

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'password-updated');
    }
}