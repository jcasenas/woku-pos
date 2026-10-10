<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class OrderItemTopping extends Model
{
    use BumpsSyncVersion;
    
    // Pivot table, no timestamps columns
    public $timestamps = false;

    protected $primaryKey = 'order_item_topping_id';

    protected $fillable = [
        'order_item_id',
        'topping_id',
        'price',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $row) {
            if (empty($row->sync_uuid)) {
                $row->sync_uuid = (string) Str::ulid();
            }
        });
    }

    // Relationships
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id', 'order_item_id');
    }

    public function topping()
    {
        return $this->belongsTo(Topping::class, 'topping_id', 'topping_id');
    }

    // Scopes
    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}