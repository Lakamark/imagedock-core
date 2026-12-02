<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Operation;

use ImageDock\Core\Attributes\PublicApi;
use RuntimeException;

/**
 * Indicates that an operation is not supported by a component.
 */
#[PublicApi]
final class UnsupportedOperationException extends RuntimeException
{
}
