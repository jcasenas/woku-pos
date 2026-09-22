<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ToppingIngredient extends Model
{
    // Pivot table, no timestamps columns
    public $timestamps = false;

    protected $primaryKey = 'topping_ingredient_id';

    protected $fillable = [
        'topping_id',
        'ingredient_id',
        'estimate_portion',
    ];

    protected function casts(): array
    {
        return [
            'estimate_portion' => 'decimal:2',
        ];
    }

    // Relationships
    public function topping()
    {
        return $this->belongsTo(Topping::class, 'topping_id', 'topping_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'ingredient_id', 'ingredient_id');
    }
}
