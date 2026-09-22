<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Topping extends Model
{
    use HasFactory;

    protected $primaryKey = 'topping_id';

    protected $fillable = [
        'topping_name',
        'price',
        'topping_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function isBase(): bool
    {
        return $this->topping_type === 'base';
    }

    public function isExtra(): bool
    {
        return $this->topping_type === 'extra';
    }

    // Relationships
    public function toppingIngredients()
    {
        return $this->hasMany(ToppingIngredient::class, 'topping_id', 'topping_id');
    }

    public function orderItemToppings()
    {
        return $this->hasMany(OrderItemTopping::class, 'topping_id', 'topping_id');
    }
}
