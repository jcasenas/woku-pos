<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasFactory;

    protected $primaryKey = 'menu_item_id';

    protected $fillable = [
        'menu_name',
        'category',
        'base_price',
        'price_with_toppings',
        'has_toppings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'price_with_toppings' => 'decimal:2',
            'has_toppings' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    // Relationships
    public function menuItemIngredients()
    {
        return $this->hasMany(MenuItemIngredient::class, 'menu_item_id', 'menu_item_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'menu_item_id', 'menu_item_id');
    }
}
