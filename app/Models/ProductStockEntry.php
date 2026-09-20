<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductStockEntry extends Model
{
    protected $fillable = [
        'menu_item_id',
        'staff_id',
        'type',
        'quantity_before',
        'quantity_after',
        'cost',
        'entry_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'integer',
            'quantity_after' => 'integer',
            'cost' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    // Relationships
    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
