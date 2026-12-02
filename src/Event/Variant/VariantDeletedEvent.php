<?php

declare(strict_types=1);

namespace ImageDock\Core\Event\Variant;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Represents the successful deletion of an image variant.
 *
 * This event is dispatched after the storage adapter has
 * successfully deleted an individual variant.
 *
 * It is not dispatched for variants removed as part of
 * an original image cascade deletion.
 */
#[PublicApi]
final readonly class VariantDeletedEvent
{
    /**
     * Initialize the variant deleted event.
     *
     * @param string $originalId The identifier of the original image.
     * @param string $variantName The name of the deleted variant.
     */
    public function __construct(
        public string $originalId,
        public string $variantName,
    ) {
    }
}
