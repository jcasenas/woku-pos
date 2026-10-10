<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class MenuItem extends Model
{
    use HasFactory, BumpsSyncVersion;

    protected $primaryKey = 'menu_item_id';

    protected $fillable = [
        'menu_name',
        'category',
        'base_price',
        'has_toppings',
        'is_active',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'base_price'   => 'decimal:2',
            'has_toppings' => 'boolean',
            'is_active'    => 'boolean',
            'synced_at'    => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $item) {
            if (empty($item->sync_uuid)) {
                $item->sync_uuid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'menu_item_id';
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    public function ingredients()
    {
        return $this->belongsToMany(
            Ingredient::class,
            'menu_item_ingredients',
            'menu_item_id',
            'ingredient_id'
        )->withPivot('estimate_portion');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'menu_item_id', 'menu_item_id');
    }

    // ----------------------------------------------------------------
    // Scopes
    // ----------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    public function isWokuFan(): bool
    {
        return $this->category === 'woku_fan';
    }

    public function isSoda(): bool
    {
        return $this->category === 'fruit_soda';
    }

    public function isCannedDrink(): bool
    {
        return $this->category === 'canned_drink';
    }
}