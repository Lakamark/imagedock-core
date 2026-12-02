<?php

namespace ImageDock\Core\Exception\Engine;

use ImageDock\Core\Attributes\PublicApi;
use RuntimeException;

/**
 * Indicates that an image engine cannot run in the current environment.
 */
#[PublicApi]
class UnsupportedEngineException extends RuntimeException
{
    public function __construct(
        public readonly string $engineName,
        string $reason,
    ) {
        parent::__construct("Image engine '$engineName' is unavailable. $reason");
    }
}
