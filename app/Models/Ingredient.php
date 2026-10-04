<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    use HasFactory;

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
        ];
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

    /**
     * The stock_in batch whose expiry date drives the badge on Inventory.
     *
     * Only batches created since the ingredient was last zeroed are
     * considered — RestockService clears the expiry_date on every earlier
     * batch when a new stock-in lands, so in practice this returns the
     * *most recent* restock's batch.
     *
     * Returns null when:
     *   - the ingredient has no stock on hand (nothing on the shelf means
     *     nothing to expire), or
     *   - no stock-in row for this ingredient has an expiry date.
     */
    public function nextExpiringBatch(): ?InventoryTransaction
    {
        // Empty shelf: no expiry to warn about. Without this guard, a
        // historical batch's expiry keeps showing long after the stock
        // was zeroed out by a correction or a full depletion.
        if ((float) $this->current_stock <= 0) {
            return null;
        }

        // Most recent stock-in with an expiry date, not the earliest.
        // Earlier batches are expected to have been consumed or
        // consolidated into the current stock when a new batch landed —
        // RestockService nulls their expiry_date at that point. What
        // remains is the current batch's expiry, which is what the
        // badge on Inventory should reflect.
        return $this->inventoryTransactions()
            ->stockIns()
            ->whereHas('stockIn', fn ($q) => $q->whereNotNull('expiry_date'))
            ->with('stockIn')
            ->orderByDesc('transaction_id')
            ->first();
    }

    /**
     * Days until this ingredient's current batch expires.
     *
     * Null when the ingredient has no stock on hand, or when no batch
     * carries an expiry date. Negative when the expiry is already past.
     */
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
}