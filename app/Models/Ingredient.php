<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class Ingredient extends Model
{
    use HasFactory, BumpsSyncVersion;

    protected $primaryKey = 'ingredient_id';

    protected $fillable = [
        'ingredient_name',
        'category',
        'unit',
        'stock_unit',
        'stock_unit_factor',
        'stock_threshold',
        'current_stock',
        'is_active',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'stock_threshold'   => 'decimal:2',
            'current_stock'     => 'decimal:2',
            // decimal(14,6) in the schema — the seasoning factors
            // (0.142857, 0.055556) need all six places or they round to
            // 0.14 / 0.06 on read and throw off every restock.
            'stock_unit_factor' => 'decimal:6',
            'is_active'         => 'boolean',
            'synced_at'         => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $ingredient) {
            if (empty($ingredient->sync_uuid)) {
                $ingredient->sync_uuid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ingredient_id';
    }

    public function countUnit(): string
    {
        return $this->stock_unit ?: $this->unit;
    }

    public function countUnitFactor(): float
    {
        if (! $this->stock_unit) {
            return 1.0;
        }

        return (float) $this->stock_unit_factor ?: 1.0;
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        return $this->current_stock <= 0;
    }

    // ----------------------------------------------------------------
    // Expiry helpers
    // ----------------------------------------------------------------

    public function nextExpiringBatch(): ?InventoryTransaction
    {
        if ((float) $this->current_stock <= 0) {
            return null;
        }

        return $this->inventoryTransactions()
            ->stockIns()
            ->whereHas('stockIn', fn ($q) => $q->whereNotNull('expiry_date'))
            ->with('stockIn')
            ->orderByDesc('transaction_id')
            ->first();
    }

    public function daysUntilExpiry(): ?int
    {
        $batch = $this->nextExpiringBatch();

        if (! $batch || ! $batch->stockIn?->expiry_date) {
            return null;
        }

        return (int) today()->diffInDays($batch->stockIn->expiry_date, false);
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    public function menuItems()
    {
        return $this->belongsToMany(
            MenuItem::class,
            'menu_item_ingredients',
            'ingredient_id',
            'menu_item_id'
        )->withPivot('estimate_portion');
    }

    public function toppings()
    {
        return $this->belongsToMany(
            Topping::class,
            'topping_ingredients',
            'ingredient_id',
            'topping_id'
        )->withPivot('estimate_portion');
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'ingredient_id', 'ingredient_id');
    }

    // Scopes
    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}