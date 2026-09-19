<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ToppingIngredient extends Model
{
    protected $fillable = [
        'topping_id',
        'ingredient_id',
        'quantity_per_serving',
    ];

    protected function casts(): array
    {
        return [
            'quantity_per_serving' => 'decimal:2',
        ];
    }

    // Relationships
    public function topping()
    {
        return $this->belongsTo(Topping::class);
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}
