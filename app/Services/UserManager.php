<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Staff account rules. The one rule behind all of them: you can only manage
 * people whose role is BELOW yours.
 *
 *   super_admin (hidden developer account)  -> manages admins and cashiers
 *   admin (the co-owners)                   -> manages cashiers
 *   cashier                                 -> manages nobody
 *
 * To let admins manage each other too, change `<` to `<=` in canManage()
 * and assignableRoles().
 */
class UserManager
{
    private const RANK = ['cashier' => 1, 'admin' => 2, 'super_admin' => 3];

    public function rank(?string $role): int
    {
        return self::RANK[$role] ?? 0;
    }

    /**
     * The roles this person is allowed to give to someone else.
     *
     * @return array<int, string>
     */
    public function assignableRoles(User $actor): array
    {
        return array_keys(array_filter(self::RANK, fn ($rank) => $rank < $this->rank($actor->role)));
    }

    public function canManage(User $actor, User $target): bool
    {
        return $this->rank($target->role) < $this->rank($actor->role);
    }

    /**
     * @param  array{name: string, username: string, role: string, position?: ?string, password: string}  $data
     */
    public function create(array $data): User
    {
        $user = new User();

        // forceFill because the account is set up in one go by an admin
        $user->forceFill([
            'name' => $data['name'],
            'username' => $data['username'],
            'role' => $data['role'],
            'position' => $this->positionFor($data),
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ])->save();

        return $user;
    }

    /**
     * @param  array{name: string, username: string, role: string, position?: ?string}  $data
     */
    public function update(User $user, array $data): User
    {
        $user->forceFill([
            'name' => $data['name'],
            'username' => $data['username'],
            'role' => $data['role'],
            'position' => $this->positionFor($data),
        ])->save();

        return $user;
    }

    public function setActive(User $user, bool $active): void
    {
        $user->forceFill(['is_active' => $active])->save();
    }

    public function resetPassword(User $user, string $password): void
    {
        $user->forceFill(['password' => Hash::make($password)])->save();
    }

    // Position (CEO, Marketing Manager, ...) only means something for admins
    private function positionFor(array $data): ?string
    {
        return $data['role'] === 'admin' ? (filled($data['position'] ?? null) ? trim($data['position']) : null) : null;
    }
}
