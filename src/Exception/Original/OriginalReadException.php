<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Original;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageReadException;

#[PublicApi]
final class OriginalReadException extends StorageReadException
{
}
