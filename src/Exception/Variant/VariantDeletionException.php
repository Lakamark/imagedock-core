<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageDeletionException;

/**
 * Indicates that a stored variant could not be deleted.
 */
#[PublicApi]
final class VariantDeletionException extends StorageDeletionException
{
}
