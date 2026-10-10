<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per-table sync bookkeeping. One row per syncable table.
 *
 * Read and written by the sync workers. `last_pushed_at` is stamped
 * after a successful push; `last_pulled_at` after a successful pull.
 * `last_pulled_version` is the highest `sync_version` seen from the
 * cloud for this table — the next pull asks for rows with a higher
 * version.
 */
class SyncState extends Model
{
    protected $table = 'sync_state';

    protected $fillable = [
        'table_name',
        'last_pushed_uuid',
        'last_pushed_at',
        'last_pulled_at',
        'last_pulled_version',
    ];

    protected function casts(): array
    {
        return [
            'last_pushed_at' => 'datetime',
            'last_pulled_at' => 'datetime',
            'last_pulled_version' => 'integer',
        ];
    }

    public static function forTable(string $table): self
    {
        return static::firstOrCreate(['table_name' => $table]);
    }

    public function markPushed(?string $lastUuid = null): void
    {
        $this->update([
            'last_pushed_uuid' => $lastUuid,
            'last_pushed_at' => now(),
        ]);
    }

    public function markPulled(int $highestVersion = 0): void
    {
        $this->update([
            'last_pulled_at' => now(),
            'last_pulled_version' => max(
                (int) $this->last_pulled_version,
                $highestVersion,
            ),
        ]);
    }

    public function lastPulledVersion(): int
    {
        return (int) $this->last_pulled_version;
    }
}