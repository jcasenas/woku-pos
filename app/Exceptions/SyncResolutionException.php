<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a foreign key's sync_uuid can't be resolved to a local
 * id — the parent hasn't landed on the cloud yet, or the sync_uuid
 * is invalid. Treated as a transient conflict: the tablet retries
 * the row on the next cycle.
 */
class SyncResolutionException extends RuntimeException
{
}