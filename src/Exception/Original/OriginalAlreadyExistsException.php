<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Original;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Storage\StorageWriteException;

#[PublicApi]
final class OriginalAlreadyExistsException extends StorageWriteException
{
    public function __construct(public readonly string $originalId)
    {
        parent::__construct("An original with ID '$originalId' already exists.");
    }
}
