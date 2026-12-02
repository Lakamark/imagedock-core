<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Engine;

use ImageDock\Core\Attributes\PublicApi;
use InvalidArgumentException;

/**
 * Indicates that the configured image engine name is unknown.
 */
#[PublicApi]
final class UnknownEngineException extends InvalidArgumentException
{
    public function __construct(public readonly string $engineName)
    {
        parent::__construct("Unknown image engine '$engineName'.");
    }
}
