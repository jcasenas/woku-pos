<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class Topping extends Model
{
    use HasFactory, BumpsSyncVersion;

    protected $primaryKey = 'topping_id';

    protected $fillable = [
        'topping_name',
        'price',
        'topping_type',
        'is_active',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'price'     => 'decimal:2',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $topping) {
            if (empty($topping->sync_uuid)) {
                $topping->sync_uuid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'topping_id';
    }

    // ----------------------------------------------------------------
    // Relationships
    // ----------------------------------------------------------------

    public function ingredients()
    {
        return $this->belongsToMany(
            Ingredient::class,
            'topping_ingredients',
            'topping_id',
            'ingredient_id'
        )->withPivot('estimate_portion');
    }

    public function orderItemToppings()
    {
        return $this->hasMany(OrderItemTopping::class, 'topping_id', 'topping_id');
    }

    // ----------------------------------------------------------------
    // Scopes
    // ----------------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeBase($query)
    {
        return $query->where('topping_type', 'base');
    }

    public function scopeExtra($query)
    {
        return $query->where('topping_type', 'extra');
    }

    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    public function isBase(): bool
    {
        return $this->topping_type === 'base';
    }

    public function isExtra(): bool
    {
        return $this->topping_type === 'extra';
    }
}