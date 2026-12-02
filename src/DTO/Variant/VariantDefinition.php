<?php

declare(strict_types=1);

namespace ImageDock\Core\DTO\Variant;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Variant\InvalidVariantDefinitionException;
use ImageDock\Core\Variant\FitMode;
use ImageDock\Core\Variant\OutputFormat;

/**
 * Describes the requested dimensions and resize mode of a variant.
 */
#[PublicApi]
final readonly class VariantDefinition
{
    /**
     * @param int $maxWidth Maximum output width in pixels.
     * @param int $maxHeight Maximum output height in pixels.
     * @param FitMode $mode How the image fits within the target bounds.
     * @param OutputFormat $outputFormat Format used to encode the variant.
     * @param int $quality Quality Output Image.
     */
    public function __construct(
        public int $maxWidth,
        public int $maxHeight,
        public FitMode $mode = FitMode::Contain,
        public OutputFormat $outputFormat = OutputFormat::WebP,
        public int $quality = 80,
    ) {
        $this->assertValid($maxWidth >= 1, 'maxWidth', 'Maximum width must be at least 1 pixel.');
        $this->assertValid($maxHeight >= 1, 'maxHeight', 'Maximum height must be at least 1 pixel.');
        $this->assertValid($quality >= 0 && $quality <= 100, 'quality', 'Quality must be between 0 and 100.');
    }

    /**
     * Validate a field in the variant definition.
     *
     * @throws InvalidVariantDefinitionException If the validation condition is false.
     */
    private function assertValid(bool $condition, string $key, string $message): void
    {
        if (!$condition) {
            throw new InvalidVariantDefinitionException(
                key: $key,
                reason: $message
            );
        }
    }
}
