<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

use App\Models\Concerns\BumpsSyncVersion;

class Report extends Model
{
    use BumpsSyncVersion;
    
    protected $fillable = [
        'generated_by',
        'report_type',
        'period_start',
        'period_end',
        'file_path',
        'generated_at',
        'sync_uuid',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'generated_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $report) {
            if (empty($report->sync_uuid)) {
                $report->sync_uuid = (string) Str::ulid();
            }
        });
    }

    // Relationships
    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by', 'user_id');
    }

    // Scopes
    public function scopeUnsynced($query)
    {
        return $query->whereNull('synced_at');
    }
}