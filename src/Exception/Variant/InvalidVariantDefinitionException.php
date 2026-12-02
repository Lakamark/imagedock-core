<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\PublicApi;
use InvalidArgumentException;

/**
 * Indicates that a field in a variant definition has an invalid value.
 */
#[PublicApi]
final class InvalidVariantDefinitionException extends InvalidArgumentException
{
    public function __construct(
        public readonly string $key,
        string $reason,
    ) {
        parent::__construct("Invalid variant definition field '{$key}'. {$reason}");
    }
}
