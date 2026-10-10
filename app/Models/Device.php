<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Device extends Model
{
    protected $fillable = [
        'device_id',
        'name',
        'token',
        'last_seen_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public static function generateToken(): string
    {
        return 'woku_' . Str::random(48);
    }

    /**
     * Look up a device by its plaintext token. Iterates active devices
     * and Hash::check's the token against each — slow in theory, but
     * at one stall with one tablet this is 1-2 rows.
     */
    public static function findByToken(string $plaintextToken): ?self
    {
        return self::where('is_active', true)
            ->get()
            ->first(fn (self $device) => Hash::check($plaintextToken, $device->token));
    }

    public function touchLastSeen(): void
    {
        $this->update(['last_seen_at' => now()]);
    }
}