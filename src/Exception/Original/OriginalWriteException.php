<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Original;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageWriteException;

/**
 * Indicates that an original image could not be stored.
 */
#[PublicApi]
final class OriginalWriteException extends StorageWriteException
{
}
