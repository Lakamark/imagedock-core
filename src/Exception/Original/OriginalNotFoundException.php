<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Original;

use ImageDock\Core\Attributes\PublicApi;
use RuntimeException;

#[PublicApi]
final class OriginalNotFoundException extends RuntimeException
{
    public function __construct(public readonly string $originalId)
    {
        parent::__construct("No original image found for ID '{$originalId}'.");
    }
}
