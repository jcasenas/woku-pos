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
            'current_stock' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->stock_threshold;
    }

    // Relationships
    public function menuItemIngredients()
    {
        return $this->hasMany(MenuItemIngredient::class, 'ingredient_id', 'ingredient_id');
    }

    public function toppingIngredients()
    {
        return $this->hasMany(ToppingIngredient::class, 'ingredient_id', 'ingredient_id');
    }

    public function inventoryTransactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'ingredient_id', 'ingredient_id');
    }
}
