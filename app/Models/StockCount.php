<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    public $timestamps = false;

    // transaction_id is shared with the parent inventory_transactions row,
    // not an auto-incrementing key of its own.
    protected $primaryKey = 'transaction_id';

    public $incrementing = false;

    protected $fillable = [
        'transaction_id',
        'system_est_quantity',
        'counted_quantity',
        'variance',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'system_est_quantity' => 'decimal:2',
            'counted_quantity' => 'decimal:2',
            'variance' => 'decimal:2',
        ];
    }

    // Relationships
    public function transaction()
    {
        return $this->belongsTo(InventoryTransaction::class, 'transaction_id', 'transaction_id');
    }
}
