<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageReadException;

/**
 * Indicates that a stored variant could not be read.
 */
#[PublicApi]
final class VariantReadException extends StorageReadException
{
}
