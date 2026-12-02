<?php

declare(strict_types=1);

namespace ImageDock\Core\Variant;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Contracts\Engine\ImageEngineInterface;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Exception\Variant\VariantGenerationException;

#[PublicApi]
final readonly class VariantGenerator implements VariantGeneratorInterface
{
    public function __construct(
        private VariantDefinition $definition,
        private ImageEngineInterface $engine,
    ) {
    }

    /**
     * Generate the configured variant using the injected engine.
     *
     * @throws VariantGenerationException If the engine cannot produce the variant.
     */
    public function generate(StoredImage $original): StoredImage
    {
        return $this->engine->transform($original, $this->definition);
    }
}
