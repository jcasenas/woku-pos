<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Models\Order;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        // Cashiers see their own numbers for today, and only their own.
        $myShift = null;

        if ($user->isCashier()) {
            $todaysOrders = Order::query()
                ->where('cashier_id', $user->user_id)
                ->completed()
                ->forDate(today());

            $myShift = [
                'orders' => (clone $todaysOrders)->count(),
                'sales'  => (float) (clone $todaysOrders)->sum('total'),
            ];
        }

        return view('profile.edit', [
            'user'    => $user,
            'myShift' => $myShift,
        ]);
    }

    /**
     * Update the authenticated user's own name and username.
     *
     * Cashiers cannot change their own profile — only an admin (or lead
     * admin) can edit a cashier's account via the Users page. This is
     * enforced here even though the view hides the form for cashiers,
     * because the endpoint is still reachable if someone crafts a POST.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user->isCashier(), 403, 'Only an owner can change your account details.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->user_id, 'user_id'),
            ],
        ]);

        $user->fill($validated);
        $user->save();

        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    }
}