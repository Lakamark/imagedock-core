<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Storage;

use ImageDock\Core\Attributes\PublicApi;
use InvalidArgumentException;

#[PublicApi]
final class UnsupportedMediaTypeException extends InvalidArgumentException
{
    public function __construct(public readonly string $mediaType)
    {
        parent::__construct("This storage does not support the media type '{$mediaType}'.");
    }
}
