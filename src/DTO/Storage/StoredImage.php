<?php

declare(strict_types=1);

namespace ImageDock\Core\DTO\Storage;

use ImageDock\Core\Attributes\PublicApi;

#[PublicApi]
final readonly class StoredImage
{
    public function __construct(
        public string $bytes,
        public string $mediaType,
    ) {
    }
}
