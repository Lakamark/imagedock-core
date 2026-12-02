<?php

declare(strict_types=1);

namespace ImageDock\Core\Event\Variant;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\DTO\Storage\StoredImage;

/**
 * Represents the successful generation of an image variant.
 *
 * This event is dispatched after the generated or regenerated
 * variant has been successfully persisted by the storage adapter.
 *
 * The event provides the original identifier, the variant name,
 * and the stored image without requiring an additional storage read.
 */
#[PublicApi]
final readonly class VariantGeneratedEvent
{
    /**
     * Initialize the variant generated event.
     *
     * @param string $originalId The identifier of the original image.
     * @param string $variantName The name of the generated variant.
     * @param StoredImage $image The generated and stored image.
     */
    public function __construct(
        public string $originalId,
        public string $variantName,
        public StoredImage $image,
    ) {
    }
}
