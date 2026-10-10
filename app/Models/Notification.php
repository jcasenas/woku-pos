<?php

namespace App\Models;

use App\Models\Concerns\BumpsSyncVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Notification extends Model
{
    use BumpsSyncVersion;

    protected $primaryKey = 'notification_id';

    protected $fillable = [
        'order_id',
        'requested_by',
        'resolved_by',
        'type',
        'title',
        'message',
        'payload',
        'status',
        'resolved_at',
        'sync_uuid',
        'sync_version',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'resolved_at' => 'datetime',
            'synced_at' => 'datetime',
            'sync_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $n) {
            if (empty($n->sync_uuid)) {
                $n->sync_uuid = (string) Str::ulid();
            }
        });
    }

    public const TYPE_LABELS = [
        'void_request' => 'Void Request',
    ];

    public const STATUS_LABELS = [
        'pending'   => 'Pending',
        'approved'  => 'Approved',
        'denied'    => 'Denied',
        'cancelled' => 'Cancelled',
    ];

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by', 'user_id');
    }

    public function resolvedBy()
    {
        return $this->belongsTo(User::class, 'resolved_by', 'user_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}