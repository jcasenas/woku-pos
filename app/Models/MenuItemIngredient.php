<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class MenuItemIngredient extends Model
{
    use BumpsSyncVersion;
    
    // Pivot table, no timestamp columns
    public $timestamps = false;

    protected $primaryKey = 'menu_item_ingredient_id';

    protected $fillable = [
        'menu_item_id',
        'ingredient_id',
        'estimate_portion',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'estimate_portion' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $row) {
            if (empty($row->sync_uuid)) {
                $row->sync_uuid = (string) Str::ulid();
            }
        });
    }

    // Relationships
    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id', 'menu_item_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'ingredient_id', 'ingredient_id');
    }

    // Scopes
    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}