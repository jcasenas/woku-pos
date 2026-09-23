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
        'stock_threshold',
        'current_stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock_threshold' => 'decimal:2',
            'current_stock'   => 'decimal:2',
            'is_active'       => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ingredient_id';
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

    /**
     * Menu items whose base recipe uses this ingredient.
     * Access portion via $ingredient->menuItems->pivot->estimate_portion.
     */
    public function menuItems()
    {
        return $this->belongsToMany(
            MenuItem::class,
            'menu_item_ingredients',
            'ingredient_id',
            'menu_item_id'
        )->withPivot('estimate_portion');
    }

    /**
     * Toppings whose recipe uses this ingredient.
     */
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