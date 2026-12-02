<?php

declare(strict_types=1);

namespace ImageDock\Core\Event\Attributes;

use Attribute;
use ImageDock\Core\Attributes\PublicApi;

/**
 * Marks an invokable class as an ImageDock event listener.
 *
 * The event type is resolved from the signature of the
 * listener's __invoke() method.
 */
#[PublicApi]
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AsImageDockListener
{
    /**
     * Creates a listener attribute.
     *
     * @param int $priority The listener execution priority.
     */
    public function __construct(
        public int $priority = 0,
    ) {
    }
}
