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
     * recipe unit when no distinct stock unit is configured, so an
     * ingredient without a shelf-count override behaves as it always has.
     */
    public function countUnit(): string
    {
        return $this->stock_unit ?: $this->unit;
    }

    /**
     * Multiply a quantity entered in countUnit() by this factor to get
     * the equivalent in the recipe unit (which is what current_stock is
     * expressed in). Returns 1 when no override is set, so the count is
     * passed through unchanged.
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