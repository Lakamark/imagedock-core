<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Storage;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Base exception for storage write failures.
 */
#[PublicApi]
abstract class StorageWriteException extends StorageException
{
}
