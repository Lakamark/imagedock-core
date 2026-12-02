<?php

declare(strict_types=1);

namespace ImageDock\Core\Contracts\Variant;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Variant\VariantGenerationException;

/**
 * Defines the contract for generating variants from original images.
 *
 * Implementations are responsible for transforming and encoding
 * image contents according to their configured generation strategy.
 *
 * Variant generation is independent of the storage mechanism,
 * file naming strategy, and lifecycle event publication.
 *
 * Implementations must return a complete encoded image whose
 * media type matches its contents.
 *
 * Persistence and lifecycle event publication are handled
 * by the operation components.
 */
#[PublicApi]
#[ExtensionPoint]
interface VariantGeneratorInterface
{
    /**
     * Generate a complete variant from the original image.
     *
     * The returned media type must match the encoded image bytes.
     *
     * The original image must remain unchanged.
     *
     * A failed generation must not return an incomplete image.
     *
     * @param StoredImage $original The original image to transform.
     *
     * @return StoredImage The complete generated variant.
     *
     * @throws VariantGenerationException If the variant cannot be
     *     generated or encoded.
     */
    public function generate(StoredImage $original): StoredImage;
}
