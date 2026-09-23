<?php

namespace App\Services;

use App\Models\User;

/**
 * Staff account management for the admin-only Users page.
 *
 * Permission hierarchy:
 *   - super_admin is provisioned outside the app (IT/vendor-level). It
 *     never reaches this controller, but canManage() still guards against
 *     it as a target so a lead admin can't edit it.
 *   - A "lead admin" (is_lead_admin = true — currently only the CEO) can
 *     manage other admins AND cashiers.
 *   - A regular admin can only manage cashiers.
 *   - No one can manage themselves through this service; self-service is
 *     handled by the Profile page.
 *
 * is_lead_admin and role are immutable through create()/update(): the CEO
 * flag is set only by the seeder, and role changes are schema-level.
 */
class UserService
{
    /**
     * @param  array{name: string, username: string, role: string, position?: ?string, password: string}  $data
     */
    public function create(array $data): User
    {
        return User::create([
            'name'          => $data['name'],
            'username'      => $data['username'],
            'role'          => $data['role'],
            'position'      => $data['position'] ?? null,
            'password'      => $data['password'],
            'is_lead_admin' => false,   // never settable from the UI
            'is_active'     => true,
        ]);
    }

    /**
     * Updates the mutable fields of a staff account. Does NOT change
     * `role` or `is_lead_admin` — those are set at creation and only a
     * schema-level change moves them.
     *
     * @param  array{name: string, username: string, position?: ?string}  $data
     */
    public function update(User $user, array $data): void
    {
        $user->update([
            'name'     => $data['name'],
            'username' => $data['username'],
            'position' => $data['position'] ?? null,
        ]);
    }

    public function setActive(User $user, bool $active): void
    {
        $user->update(['is_active' => $active]);
    }

    public function resetPassword(User $user, string $password): void
    {
        // The 'hashed' cast on User handles hashing — assign plaintext here
        $user->update(['password' => $password]);
    }

    /**
     * True when $viewer may edit, deactivate, or reset $target's account.
     * Delegates to User::canManage() so the rule has one definition.
     */
    public function canManage(User $viewer, User $target): bool
    {
        return $viewer->canManage($target);
    }
}