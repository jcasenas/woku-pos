<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockIn extends Model
{
    public $timestamps = false;

    // transaction_id is shared with the parent inventory_transactions row,
    // not an auto-incrementing key of its own.
    protected $primaryKey = 'transaction_id';

    public $incrementing = false;

    protected $fillable = [
        'transaction_id',
        'cost',
        'expiry_date',
        'receipt_no',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'expiry_date' => 'date',
        ];
    }

    // Relationships
    public function transaction()
    {
        return $this->belongsTo(InventoryTransaction::class, 'transaction_id', 'transaction_id');
    }
}
