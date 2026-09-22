<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItemTopping extends Model
{
    // Pivot table, no timestamps columns
    public $timestamps = false;

    protected $primaryKey = 'order_item_topping_id';

    protected $fillable = [
        'order_item_id',
        'topping_id',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    // Relationships
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id', 'order_item_id');
    }

    public function topping()
    {
        return $this->belongsTo(Topping::class, 'topping_id', 'topping_id');
    }
}
