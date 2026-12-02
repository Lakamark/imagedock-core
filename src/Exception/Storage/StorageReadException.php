<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Storage;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Base exception for storage read and listing failures.
 */
#[PublicApi]
abstract class StorageReadException extends StorageException
{
}
