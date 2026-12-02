<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Original;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageDeletionException;
use Throwable;

/**
 * Indicates that deletion of an original and its variants could not be completed.
 */
#[PublicApi]
final class OriginalDeletionException extends StorageDeletionException
{
    public function __construct(
        public readonly string $originalId,
        Throwable $previous,
    ) {
        parent::__construct(
            "Could not complete deletion of original '$originalId'.",
            previous: $previous,
        );
    }
}
