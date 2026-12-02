<?php

declare(strict_types=1);

namespace ImageDock\Core\Event\Attributes;

use Attribute;
use ImageDock\Core\Attributes\PublicApi;

/**
 * Marks a class as an ImageDock event subscriber.
 *
 * A subscriber declares multiple event-to-method associations,
 * each with an optional execution priority.
 */
#[PublicApi]
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AsImageDockSubscriber
{
    /**
     * Creates a subscriber attribute.
     *
     * @param list<array{
     *     event: class-string,
     *     method: string,
     *     priority?: int
     * }> $events The event declarations.
     */
    public function __construct(
        public array $events,
    ) {
    }
}
