<?php

declare(strict_types=1);

namespace ImageDock\Core\Variant;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Defines the encoding format of a generated variant.
 */
#[PublicApi]
enum OutputFormat: string
{
    case Png = 'image/png';
    case WebP = 'image/webp';
    case Jpeg = 'image/jpeg';
}
