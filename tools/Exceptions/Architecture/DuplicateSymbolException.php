<?php

declare(strict_types=1);

namespace ImageDock\Tools\Exceptions\Architecture;

use RuntimeException;

/**
 * Indicates that a PHP symbol is already registered in the index.
 */
final class DuplicateSymbolException extends RuntimeException
{
}
