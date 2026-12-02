<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Storage;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Base exception for storage deletion and recovery failures.
 */
#[PublicApi]
abstract class StorageDeletionException extends StorageException
{
}
