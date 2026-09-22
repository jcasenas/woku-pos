<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $primaryKey = 'order_item_id';

    protected $fillable = [
        'order_id',
        'menu_item_id',
        'quantity',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id', 'menu_item_id');
    }

    // Pivot rows — up to one 'base' topping and one 'extra' per cup
    public function orderItemToppings()
    {
        return $this->hasMany(OrderItemTopping::class, 'order_item_id', 'order_item_id');
    }

    public function toppings()
    {
        return $this->belongsToMany(
            Topping::class,
            'order_item_toppings',
            'order_item_id',
            'topping_id',
            'order_item_id',
            'topping_id',
        )->withPivot('price');
    }
}
