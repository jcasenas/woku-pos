<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStaffRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Admin-only staff accounts. Accounts are deactivated, never deleted,
 * because orders/restocks/reports point back to the person who made them.
 *
 * Permission rule (see User::canManage()):
 *   - Lead admin (CEO) can manage admins and cashiers
 *   - Regular admin can only manage cashiers
 *   - No one can manage themselves through this page (profile handles that)
 *   - super_admin is never manageable here
 *
 * super_admin never appears in the listing — User::visibleTo() hides it.
 */
class UserController extends Controller
{
    public function __construct(private UserService $users)
    {
    }

    public function index(Request $request): View
    {
        $role = in_array($request->query('role'), ['admin', 'cashier'], true) ? $request->query('role') : null;
        $search = trim((string) $request->query('q'));

        $staff = User::visibleTo($request->user())
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($match) => $match->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%")
            ))
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'staff' => $staff,
            'role' => $role,
            'search' => $search,
            'canManageAdmins' => $request->user()->isLeadAdmin(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated());

        AuditLog::record($request->user()->user_id, 'user.created', "Added {$user->role} account {$user->username}");

        return redirect()->route('users.index')->with('status', "{$user->name} was added.");
    }

    public function update(StoreStaffRequest $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);

        $this->users->update($user, $request->validated());

        AuditLog::record($request->user()->user_id, 'user.updated', "Edited account {$user->username}");

        return back()->with('status', "{$user->name} was updated.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);

        $this->users->setActive($user, ! $user->is_active);

        AuditLog::record(
            $request->user()->user_id,
            $user->is_active ? 'user.activated' : 'user.deactivated',
            ($user->is_active ? 'Activated' : 'Deactivated')." account {$user->username}"
        );

        return back()->with('status', $user->name.($user->is_active ? ' can log in again.' : ' was deactivated and can no longer log in.'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $user);

        $data = $request->validate([
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $this->users->resetPassword($user, $data['password']);

        AuditLog::record($request->user()->user_id, 'user.password_reset', "Reset the password for {$user->username}");

        return back()->with('status', "{$user->name}'s password was reset.");
    }

    /**
     * 403s if the viewer cannot manage the target. Centralized so every
     * mutating action goes through the same rule.
     */
    private function authorizeManage(Request $request, User $target): void
    {
        abort_unless(
            $this->users->canManage($request->user(), $target),
            403,
            'You do not have permission to manage this account.'
        );
    }
}