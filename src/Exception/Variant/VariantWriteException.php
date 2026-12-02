<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageWriteException;

/**
 * Indicates that a variant could not be written or published.
 */
#[PublicApi]
final class VariantWriteException extends StorageWriteException
{
}
