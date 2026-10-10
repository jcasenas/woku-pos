<?php

namespace App\Models;

use App\Models\Concerns\BumpsSyncVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    use BumpsSyncVersion;

    // Rows are only ever added, never edited, so there is no updated_at
    public $timestamps = false;

    protected $fillable = ['user_id', 'action', 'description', 'ip_address', 'sync_uuid', 'synced_at', 'created_at'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /** How each action is shown on the Audit page */
    public const LABELS = [
        'auth.login' => 'Logged in',
        'auth.logout' => 'Logged out',
        'order.created' => 'Order taken',
        'order.voided' => 'Order voided',
        'receipt.printed' => 'Receipt printed',
        'stock.restocked' => 'Restock',
        'stock.counted' => 'Stock count',
        'stock.corrected' => 'Stock correction',
        'stock.restored' => 'Stock restored',
        'ingredient.created' => 'Ingredient added',
        'ingredient.updated' => 'Ingredient edited',
        'ingredient.archived' => 'Ingredient archived',
        'ingredient.restored' => 'Ingredient restored',
        'product.created' => 'Product added',
        'product.price_changed' => 'Price changed',
        'product.enabled' => 'Product enabled',
        'product.disabled' => 'Product disabled',
        'topping.created' => 'Topping added',
        'topping.updated' => 'Topping edited',
        'topping.enabled' => 'Topping enabled',
        'topping.disabled' => 'Topping disabled',
        'user.created' => 'User added',
        'user.updated' => 'User edited',
        'user.deactivated' => 'User deactivated',
        'user.activated' => 'User activated',
        'user.password_reset' => 'Password reset',
        'report.exported' => 'Report exported',
        'stock.disposed' => 'Stock disposal',
        'notification.created'   => 'Approval requested',
        'notification.approved'  => 'Approval granted',
        'notification.denied'    => 'Approval denied',
        'notification.cancelled' => 'Approval cancelled',
    ];

    /** Filter options on the Activity tab: prefix => label */
    public const TYPES = [
        'order' => 'Orders',
        'receipt' => 'Receipts',
        'stock' => 'Stock',
        'ingredient' => 'Ingredients',
        'product' => 'Products',
        'topping' => 'Toppings',
        'user' => 'Users',
        'report' => 'Reports',
        'notification' => 'Approvals',
    ];

    public static function record(?int $userId, string $action, ?string $description = null): void
    {
        try {
            static::create([
                'user_id' => $userId,
                'action' => $action,
                'description' => $description === null ? null : mb_substr($description, 0, 255),
                'ip_address' => function_exists('request') ? request()->ip() : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            if (function_exists('report')) {
                report($e);
            }
        }
    }

    protected static function booted(): void
    {
        static::creating(function (self $log) {
            if (empty($log->created_at)) {
                $log->created_at = now();
            }
            if (empty($log->sync_uuid)) {
                $log->sync_uuid = (string) Str::ulid();
            }
        });
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}