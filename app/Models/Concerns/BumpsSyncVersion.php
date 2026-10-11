<?php

namespace App\Models\Concerns;

trait BumpsSyncVersion
{
    protected static function bootBumpsSyncVersion(): void
    {
        // New rows start at version 1, not 0, so the pull query
        // `sync_version > last_pulled_version` catches them on the
        // client's very first pull (when last_pulled_version is 0).
        static::creating(function ($model) {
            if (empty($model->sync_version)) {
                $model->sync_version = 1;
            }
        });

        static::updating(function ($model) {
            $model->sync_version = ((int) ($model->sync_version ?? 0)) + 1;
        });
    }
}