<?php

declare(strict_types=1);

namespace ImageDock\Core\Attributes;

use Attribute;

/**
 * Marks a component as internal to the ImageDock architecture.
 *
 * This attribute provides metadata for architectural validation.
 * It does not enforce access restrictions at runtime.
 */
#[Attribute(Attribute::TARGET_CLASS)]
#[Internal]
final class Internal
{
}
