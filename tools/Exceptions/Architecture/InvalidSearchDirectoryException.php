<?php

declare(strict_types=1);

namespace ImageDock\Tools\Exceptions\Architecture;

use InvalidArgumentException;

/**
 * Indicates that the directory provided for PHP file discovery is invalid.
 */
final class InvalidSearchDirectoryException extends InvalidArgumentException
{
}
