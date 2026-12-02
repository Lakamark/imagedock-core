<?php

declare(strict_types=1);

namespace ImageDock\Core\Event\Original;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\DTO\Storage\StoredImage;

/**
 * Represents the successful persistence of an original image.
 *
 * This event is dispatched after the storage adapter has
 * successfully stored the original image.
 *
 * It exposes the generated original identifier and the image
 * supplied to the storage adapter without requiring an
 * additional storage read.
 */
#[PublicApi]
final readonly class OriginalStoredEvent
{
    /**
     * Initialize the original stored event.
     *
     * @param string $originalId The generated original image ID.
     * @param StoredImage $image The successfully stored image.
     */
    public function __construct(
        public string $originalId,
        public StoredImage $image,
    ) {
    }
}
