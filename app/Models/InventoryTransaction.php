<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class InventoryTransaction extends Model
{
    use BumpsSyncVersion;
    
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
        'stock_out_reason',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'quantity' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $transaction) {
            // Always set created_at from PHP so it respects APP_TIMEZONE.
            // SQLite's CURRENT_TIMESTAMP is always UTC and can't be changed
            // via the connection config, so the migration's ->useCurrent()
            // default would store the wrong time.
            if (empty($transaction->created_at)) {
                $transaction->created_at = now();
            }

            if (empty($transaction->sync_uuid)) {
                $transaction->sync_uuid = (string) Str::ulid();
            }
        });
    }

    /** Human label for a stock_out_reason value */
    public const STOCK_OUT_REASON_LABELS = [
        'sale'       => 'Sale',
        'waste'      => 'Waste',
        'spill'      => 'Spill',
        'expired'    => 'Expired',
        'other'      => 'Other',
        'correction' => 'Correction',
    ];

    public function stockOutReasonLabel(): string
    {
        return self::STOCK_OUT_REASON_LABELS[$this->stock_out_reason] ?? '—';
    }

    public function relativeTime(): string
    {
        $seconds = (int) $this->created_at->diffInSeconds(now());

        if ($seconds < 60) {
            return 'just now';
        }
        if ($seconds < 3600) {
            return (int) ($seconds / 60).'m ago';
        }
        if ($seconds < 86400) {
            return (int) ($seconds / 3600).'h ago';
        }
        if ($seconds < 604800) {
            return (int) ($seconds / 86400).'d ago';
        }

        return $this->created_at->format('M j');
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
     * corrections, disposals, and for stock_in rows that came from a
     * restock rather than a void reversal.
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

    /**
     * Sale-driven stock_outs only.
     */
    public function scopeSales($query)
    {
        return $query->where('transaction_type', 'stock_out')
            ->where('stock_out_reason', 'sale');
    }

    /**
     * Disposal stock_outs only (waste, spill, expired, other).
     * Excludes admin corrections — those have their own scope.
     */
    public function scopeDisposals($query)
    {
        return $query->where('transaction_type', 'stock_out')
            ->whereIn('stock_out_reason', ['waste', 'spill', 'expired', 'other']);
    }

    /**
     * Admin downward corrections only — a fix to a wrong stock number,
     * not a physical disposal.
     */
    public function scopeCorrections($query)
    {
        return $query->where('transaction_type', 'stock_out')
            ->where('stock_out_reason', 'correction');
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}