<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'unit',
        'quantity_on_hand',
        'min_stock_threshold',
        'expiration_date',
        'cost_per_unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'decimal:2',
            'min_stock_threshold' => 'decimal:2',
            'cost_per_unit' => 'decimal:2',
            'expiration_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isLowStock(): bool
    {
        return $this->quantity_on_hand <= $this->min_stock_threshold;
    }

    // Relationships
    public function menuItemIngredients()
    {
        return $this->hasMany(MenuItemIngredient::class);
    }

    public function toppingIngredients()
    {
        return $this->hasMany(ToppingIngredient::class);
    }

    public function replenishments()
    {
        return $this->hasMany(Replenishment::class);
    }
}
