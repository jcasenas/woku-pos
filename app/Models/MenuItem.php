<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'base_price',
        'price_with_toppings',
        'has_toppings',
        'is_active',
        'quantity_on_hand',
        'min_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'price_with_toppings' => 'decimal:2',
            'has_toppings' => 'boolean',
            'is_active' => 'boolean',
            'quantity_on_hand' => 'integer',
            'min_stock_threshold' => 'integer',
        ];
    }

    /**
     * Counted items (canned drinks) are bought ready-made and tracked as a number
     * of units in quantity_on_hand. Everything else is made from ingredients.
     */
    public function isCounted(): bool
    {
        return $this->category === 'canned_drink';
    }

    // Relationships
    public function menuItemIngredients()
    {
        return $this->hasMany(MenuItemIngredient::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
