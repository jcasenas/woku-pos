<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryTransaction extends Model
{
    // Append-only log: created_at only, no updated_at
    const UPDATED_AT = null;

    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'ingredient_id',
        'user_id',
        'order_id',
        'transaction_date',
        'quantity',
        'unit',
        'transaction_type',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'quantity' => 'decimal:2',
        ];
    }

    // Relationships
    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'ingredient_id', 'ingredient_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * The order that caused this movement, if any. Null for manual
     * corrections and for stock_in rows that came from a restock rather
     * than a void reversal. Stock-out rows always point at their sale.
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    // One of these will be null depending on transaction_type
    public function stockIn()
    {
        return $this->hasOne(StockIn::class, 'transaction_id', 'transaction_id');
    }

    public function stockCount()
    {
        return $this->hasOne(StockCount::class, 'transaction_id', 'transaction_id');
    }

    // Scopes
    public function scopeStockIns($query)
    {
        return $query->where('transaction_type', 'stock_in');
    }

    public function scopeStockCounts($query)
    {
        return $query->where('transaction_type', 'stock_count');
    }

    public function scopeStockOuts($query)
    {
        return $query->where('transaction_type', 'stock_out');
    }
}