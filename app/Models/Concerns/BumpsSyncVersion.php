<?php

namespace App\Models\Concerns;

/**
 * Bumps `sync_version` on every update. This is what tells the pull
 * side "this row changed, ship it next time."
 *
 * Only relevant on the cloud — the tablet's local writes don't need
 * a version bump because the tablet is the one asking for changes,
 * not the one serving them.
 *
 * The hook fires on `updating` (not `creating`) because a fresh row
 * starts at version 0 and the cloud accepts that as-is. Only edits
 * move the counter.
 */
trait BumpsSyncVersion
{
    protected static function bootBumpsSyncVersion(): void
    {
        static::updating(function ($model) {
            // Bump before the update is persisted so the new value is
            // written in the same UPDATE statement.
            $model->sync_version = ((int) ($model->sync_version ?? 0)) + 1;
        });
    }
}