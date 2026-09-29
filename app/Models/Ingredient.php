<?php

namespace App\Models;

use Carbon\Carbon;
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
            'stock_unit_factor' => 'decimal:2',
            'is_active'         => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ingredient_id';
    }

    /**
     * The unit the cashier counts this ingredient in. Falls back to the
     * recipe unit when no distinct stock unit is configured.
     */
    public function countUnit(): string
    {
        return $this->stock_unit ?: $this->unit;
    }

    /**
     * Multiply a quantity entered in countUnit() by this factor to get
     * the equivalent in the recipe unit. Returns 1 when no override is set.
     */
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
     * The stock_in batch with the earliest expiry date for this ingredient.
     * Only non-null expiry dates are considered. Returns null when the
     * ingredient has no batch with an expiry date (which is the case for
     * canned drinks, condiments, disposables, and anything else without
     * a shelf life worth tracking).
     */
    public function nextExpiringBatch(): ?InventoryTransaction
    {
        return $this->inventoryTransactions()
            ->stockIns()
            ->whereHas('stockIn', fn ($q) => $q->whereNotNull('expiry_date'))
            ->with('stockIn')
            ->get()
            ->sortBy(fn ($t) => $t->stockIn->expiry_date)
            ->first();
    }

    /**
     * Days until the ingredient's soonest expiry. Null when the
     * ingredient has no batch with an expiry date. Negative when the
     * soonest expiry is already in the past.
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