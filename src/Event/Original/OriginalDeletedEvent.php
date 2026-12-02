<?php

declare(strict_types=1);

namespace ImageDock\Core\Event\Original;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Represents the successful deletion of an original image.
 *
 * This event is dispatched after the storage adapter has
 * successfully deleted the original image and its associated
 * variants.
 */
#[PublicApi]
final readonly class OriginalDeletedEvent
{
    /**
     * Initialize the original deleted event.
     *
     * @param string $originalId The identifier of the deleted original.
     */
    public function __construct(
        public string $originalId,
    ) {
    }
}
