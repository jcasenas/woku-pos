<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Replenishment extends Model
{
    use HasFactory;

    protected $fillable = [
        'ingredient_id',
        'staff_id',
        'quantity_added',
        'cost',
        'entry_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_added' => 'decimal:2',
            'cost' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    // Relationships
    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
