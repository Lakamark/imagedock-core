<?php

namespace ImageDock\Core\Contracts\Storage\Naming;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;

/**
 * Generates stable file names without directories or extensions.
 */
#[PublicApi]
#[ExtensionPoint]
interface FileNamerInterface
{
    /**
     * Return the file name for an original image.
     */
    public function nameOriginal(string $recordId): string;

    /**
     * Return the file name for a named variant of an original image.
     */
    public function nameVariant(string $recordId, string $variantName): string;
}
