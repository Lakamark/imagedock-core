<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\Internal;
use RuntimeException;

/**
 * Indicates that a variant reference could not be restored
 * after a failed image deletion.
 *
 * Both failures are preserved for diagnostic purposes.
 *
 * @internal
 */
#[Internal]
final class VariantRestorationException extends RuntimeException
{
    /**
     * @param RuntimeException $deletionFailure The image deletion failure.
     * @param RuntimeException $restorationFailure The reference restoration failure.
     */
    public function __construct(
        public readonly RuntimeException $deletionFailure,
        public readonly RuntimeException $restorationFailure,
    ) {
        parent::__construct(
            sprintf(
                'Variant deletion failed: %s Reference restoration failed: %s',
                $deletionFailure->getMessage(),
                $restorationFailure->getMessage(),
            ),
            previous: $deletionFailure,
        );
    }
}
