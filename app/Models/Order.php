<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class Order extends Model
{
    use HasFactory, BumpsSyncVersion;

    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    protected $fillable = [
        'order_number',
        'cashier_id',
        'discount_type',
        'dc_name',
        'dc_id_number',
        'subtotal',
        'discount_amount',
        'total',
        'payment_method',
        'gcash_trans_no',
        'amount_tendered',
        'change_due',
        'order_status',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'        => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total'           => 'decimal:2',
            'amount_tendered' => 'decimal:2',
            'change_due'      => 'decimal:2',
            'synced_at'       => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->sync_uuid)) {
                $order->sync_uuid = (string) Str::ulid();
            }
        });
    }

    // ----------------------------------------------------------------
    // Route binding: /receipts/{order} resolves by order_id, not id
    // ----------------------------------------------------------------

    public function getRouteKeyName(): string
    {
        return 'order_id';
    }

    // ----------------------------------------------------------------
    // Order number generation
    // ----------------------------------------------------------------

    /**
     * Generates the next order number in the format YYYYMMDD-#### where
     * #### is a per-day sequence. Unique within the day; the day prefix
     * keeps it globally unique across days.
     *
     * Uses a transaction + locking read so two concurrent cashiers can't
     * produce the same number.
     */
    public static function nextOrderNumber(): string
    {
        $date = now()->format('Ymd');

        return DB::transaction(function () use ($date) {
            $lastToday = static::where('order_number', 'like', $date.'-%')
                ->lockForUpdate()
                ->orderByDesc('order_number')
                ->value('order_number');

            $nextSeq = $lastToday
                ? ((int) substr($lastToday, -4)) + 1
                : 1;

            return $date.'-'.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        });
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id', 'user_id');
    }

    /**
     * Renamed from orderItems() for naming consistency with
     * order_item_toppings and the rest of the schema.
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    // ----------------------------------------------------------------
    // Scopes
    // ----------------------------------------------------------------

    public function scopeCompleted($query)
    {
        return $query->where('order_status', 'completed');
    }

    public function scopeVoided($query)
    {
        return $query->where('order_status', 'voided');
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('created_at', $date);
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    public function isCompleted(): bool
    {
        return $this->order_status === 'completed';
    }

    public function isVoided(): bool
    {
        return $this->order_status === 'voided';
    }

    public function isCash(): bool
    {
        return $this->payment_method === 'cash';
    }

    public function isGcash(): bool
    {
        return $this->payment_method === 'gcash';
    }

    public function hasDiscount(): bool
    {
        return $this->discount_type !== 'none';
    }
}