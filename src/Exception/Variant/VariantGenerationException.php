<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Variant;

use ImageDock\Core\Attributes\PublicApi;
use RuntimeException;

#[PublicApi]
final class VariantGenerationException extends RuntimeException
{
}
