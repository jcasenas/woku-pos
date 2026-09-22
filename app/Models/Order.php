<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $primaryKey = 'order_id';

    protected $fillable = [
        'order_number',
        'cashier_id',
        'discount_type',
        'subtotal',
        'discount_amount',
        'total',
        'payment_method',
        'amount_tendered',
        'change_amount',
        'status',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_tendered' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    public static function nextOrderNumber(): string
    {
        $next = (int) (static::max('order_id') ?? 0) + 1;

        return str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    // Relationships
    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id', 'user_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }
}
