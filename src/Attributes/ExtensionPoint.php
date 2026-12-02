<?php

declare(strict_types=1);

namespace ImageDock\Core\Attributes;

use Attribute;

/**
 * Marks a component as a supported ImageDock extension point.
 *
 * This attribute identifies components intended to be implemented
 * or extended by third-party developers.
 *
 * It provides metadata for architectural validation and does not
 * enforce extension permissions at runtime.
 */
#[Attribute(Attribute::TARGET_CLASS)]
#[Internal]
final class ExtensionPoint
{
}
