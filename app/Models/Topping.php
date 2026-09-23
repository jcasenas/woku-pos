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
            'price'     => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'topping_id';
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    /**
     * Ingredients this topping consumes per order.
     * Access portion via $topping->ingredients->pivot->estimate_portion.
     */
    public function ingredients()
    {
        return $this->belongsToMany(
            Ingredient::class,
            'topping_ingredients',
            'topping_id',
            'ingredient_id'
        )->withPivot('estimate_portion');
    }

    public function orderItemToppings()
    {
        return $this->hasMany(OrderItemTopping::class, 'topping_id', 'topping_id');
    }

    // ----------------------------------------------------------------
    // Scopes
    // ----------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeBase($query)
    {
        return $query->where('topping_type', 'base');
    }

    public function scopeExtra($query)
    {
        return $query->where('topping_type', 'extra');
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    public function isBase(): bool
    {
        return $this->topping_type === 'base';
    }

    public function isExtra(): bool
    {
        return $this->topping_type === 'extra';
    }
}