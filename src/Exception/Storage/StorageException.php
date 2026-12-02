<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Storage;

use ImageDock\Core\Attributes\PublicApi;
use RuntimeException;

/**
 * Base exception for storage operation failures.
 */
#[PublicApi]
abstract class StorageException extends RuntimeException
{
}
