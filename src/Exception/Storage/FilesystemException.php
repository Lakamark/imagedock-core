<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Storage;

use ImageDock\Core\Attributes\Internal;
use RuntimeException;

/**
 * Represents a low-level filesystem operation failure.
 *
 * This exception is intended for internal storage components and must
 * be translated into an operation-specific storage exception before
 * reaching public API consumers.
 *
 * @internal
 */
#[Internal]
final class FilesystemException extends RuntimeException
{
}
