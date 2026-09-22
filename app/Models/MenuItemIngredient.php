<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItemIngredient extends Model
{
    // Pivot table, no timestamps columns
    public $timestamps = false;

    protected $primaryKey = 'menu_item_ingredient_id';

    protected $fillable = [
        'menu_item_id',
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
    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id', 'menu_item_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'ingredient_id', 'ingredient_id');
    }
}
