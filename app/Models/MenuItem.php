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
        'has_toppings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price'   => 'decimal:2',
            'has_toppings' => 'boolean',
            'is_active'    => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'menu_item_id';
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    /**
     * Ingredients this menu item consumes per cup (base recipe).
     * Access portion via $menuItem->ingredients->pivot->estimate_portion.
     */
    public function ingredients()
    {
        return $this->belongsToMany(
            Ingredient::class,
            'menu_item_ingredients',
            'menu_item_id',
            'ingredient_id'
        )->withPivot('estimate_portion');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'menu_item_id', 'menu_item_id');
    }

    // ----------------------------------------------------------------
    // Scopes
    // ----------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    public function isWokuFan(): bool
    {
        return $this->category === 'woku_fan';
    }

    public function isSoda(): bool
    {
        return $this->category === 'fruit_soda';
    }

    public function isCannedDrink(): bool
    {
        return $this->category === 'canned_drink';
    }
}