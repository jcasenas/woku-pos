<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Staff accounts for admins and the super admin (see UserManager for who can
 * manage whom). Accounts are deactivated, never deleted, because orders,
 * restocks and reports point back to the person who made them.
 */
class UserController extends Controller
{
    public function __construct(private UserManager $users)
    {
    }

    public function index(Request $request): View
    {
        $actor = $request->user();

        $role = in_array($request->query('role'), ['admin', 'cashier'], true) ? $request->query('role') : null;
        $search = trim((string) $request->query('q'));

        $staff = User::query()
            // the super admin is a hidden developer account
            ->when(! $actor->isSuperAdmin(), fn ($query) => $query->where('role', '!=', 'super_admin'))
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
            'assignableRoles' => $this->users->assignableRoles($actor),
            'manageable' => $staff->mapWithKeys(fn ($person) => [$person->user_id => $this->users->canManage($actor, $person)])->all(),
        ]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated());

        AuditLog::record($request->user()->user_id, 'user.created', "Added {$user->role} account {$user->username}");

        return redirect()->route('users.index')->with('status', "{$user->name} was added.");
    }

    public function update(StaffRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->validated());

        AuditLog::record($request->user()->user_id, 'user.updated', "Edited account {$user->username}");

        return back()->with('status', "{$user->name} was updated.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->users->canManage($request->user(), $user), 403);

        $this->users->setActive($user, ! $user->is_active);

        AuditLog::record($request->user()->user_id, $user->is_active ? 'user.activated' : 'user.deactivated', ($user->is_active ? 'Activated' : 'Deactivated')." account {$user->username}");

        return back()->with('status', $user->name.($user->is_active ? ' can log in again.' : ' was deactivated and can no longer log in.'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->users->canManage($request->user(), $user), 403);

        $data = $request->validate([
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $this->users->resetPassword($user, $data['password']);

        AuditLog::record($request->user()->user_id, 'user.password_reset', "Reset the password for {$user->username}");

        return back()->with('status', "{$user->name}'s password was reset.");
    }
}
