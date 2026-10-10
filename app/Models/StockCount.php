<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class StockCount extends Model
{
    use BumpsSyncVersion;
    
    public $timestamps = false;

    // transaction_id is shared with the parent inventory_transactions row,
    // not an auto-incrementing key of its own.
    protected $primaryKey = 'transaction_id';

    public $incrementing = false;

    protected $fillable = [
        'transaction_id',
        'system_est_quantity',
        'counted_quantity',
        'variance',
        'remarks',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'system_est_quantity' => 'decimal:2',
            'counted_quantity' => 'decimal:2',
            'variance' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $count) {
            if (empty($count->sync_uuid)) {
                $count->sync_uuid = (string) Str::ulid();
            }
        });
    }

    // Relationships
    public function transaction()
    {
        return $this->belongsTo(InventoryTransaction::class, 'transaction_id', 'transaction_id');
    }

    // Scopes
    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}