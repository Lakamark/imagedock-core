<?php

declare(strict_types=1);

namespace ImageDock\Core\Attributes;

use Attribute;

/**
 * Marks a component as part of the supported public ImageDock API.
 *
 * This attribute provides metadata for architectural validation
 * and identifies components intended for public integration.
 *
 * It does not enforce access permissions at runtime.
 */
#[Attribute(Attribute::TARGET_CLASS)]
#[Internal]
final class PublicApi
{
}
