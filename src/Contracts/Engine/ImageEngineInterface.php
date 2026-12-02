<?php

declare(strict_types=1);

namespace ImageDock\Core\Contracts\Engine;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Exception\Engine\UnsupportedEngineException;
use ImageDock\Core\Exception\Variant\VariantGenerationException;

#[PublicApi]
#[ExtensionPoint]
interface ImageEngineInterface
{
    /**
     * Return whether this engine can run in the current PHP environment.
     */
    public function isSupported(): bool;

    /**
     * Produce an encoded image according to the variant definition.
     *
     * @throws UnsupportedEngineException If the engine is unavailable.
     * @throws VariantGenerationException If the image cannot be transformed or encoded.
     */
    public function transform(StoredImage $original, VariantDefinition $definition): StoredImage;
}
