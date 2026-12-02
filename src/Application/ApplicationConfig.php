<?php

declare(strict_types=1);

namespace ImageDock\Core\Application;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Defines the local storage settings for ImageDock.
 */
#[PublicApi]
final readonly class ApplicationConfig
{
    public function __construct(
        public string $storageRoot,
        public string $originalsDirectory = 'originals',
        public string $variantsDirectory = 'variants',
        public string $engine = 'gd',
    ) {
    }
}
