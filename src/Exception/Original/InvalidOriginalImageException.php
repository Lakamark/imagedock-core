<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Original;

use ImageDock\Core\Attributes\PublicApi;
use InvalidArgumentException;

#[PublicApi]
final class InvalidOriginalImageException extends InvalidArgumentException
{
}
