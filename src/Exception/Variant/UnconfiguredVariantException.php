<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\PublicApi;
use InvalidArgumentException;

#[PublicApi]
final class UnconfiguredVariantException extends InvalidArgumentException
{
    public function __construct(public readonly string $variantName)
    {
        parent::__construct("No generator is configured for variant '$variantName'.");
    }
}
