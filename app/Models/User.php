<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class User extends Authenticatable
{
    use HasFactory, Notifiable, BumpsSyncVersion;

    protected $table = 'users';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'position',
        'is_lead_admin',
        'is_active',
        'sync_uuid',
        'synced_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            // Passwords are hashed automatically on assignment. Do NOT wrap
            // with Hash::make() anywhere else — that would double-hash.
            'password'  => 'hashed',
            'is_active' => 'boolean',
            'is_lead_admin' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            if (empty($user->sync_uuid)) {
                $user->sync_uuid = (string) Str::ulid();
            }
        });
    }

    // ----------------------------------------------------------------
    // Role helpers
    // ----------------------------------------------------------------

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLeadAdmin(): bool
    {
        // Only a real admin can be a lead admin — super_admin isn't "above"
        // an admin in this schema, it's a separate IT tier.
        return $this->role === 'admin' && (bool) $this->is_lead_admin;
    }

    /**
     * True when $this can manage $target's account.
     * - super_admin can manage anyone (vendor access)
     * - a lead admin (CEO) can manage other admins and cashiers
     * - a regular admin can only manage cashiers
     * - cashiers cannot manage anyone
     */
    public function canManage(User $target): bool
    {
        if ($this === $target) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdmin()) {
            return false;
        }

        if ($target->isAdmin()) {
            return $this->isLeadAdmin();
        }

        if ($target->isCashier()) {
            return $this->isAdmin();
        }

        return false;
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    /**
     * UI label. super_admin is masked as "Admin" so it never leaks into
     * a view if displayRole() is called for a hidden account.
     */
    public function displayRole(): string
    {
        if ($this->role === 'super_admin') {
            return 'Admin';
        }

        if ($this->position) {
            return $this->position;
        }

        return match ($this->role) {
            'admin'   => 'Admin',
            'cashier' => 'Cashier',
            default   => ucfirst($this->role),
        };
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    public function orders()
    {
        return $this->hasMany(Order::class, 'cashier_id', 'user_id');
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'user_id', 'user_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'generated_by', 'user_id');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'user_id');
    }

    /**
     * Exclude super_admins unless the given viewer is themselves a
     * super_admin. Call this explicitly when listing users in the UI.
     *
     * NOT a global scope — global scopes that call auth()->user() cause
     * recursion during login and app boot because they trigger a User
     * query while the User query is running.
     */
    public function scopeVisibleTo($query, ?User $viewer = null)
    {
        $viewer ??= auth()->user();

        if ($viewer?->isSuperAdmin()) {
            return $query;
        }

        return $query->where('role', '!=', 'super_admin');
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }

    public function getRouteKeyName(): string
    {
        return 'user_id';
    }
}