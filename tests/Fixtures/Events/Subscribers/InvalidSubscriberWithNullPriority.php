<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [ // @phpstan-ignore argument.type (Intentionally null priority.)
    [
        'event' => stdClass::class,
        'method' => 'onCreated',
        'priority' => null,
    ],
])]
final class InvalidSubscriberWithNullPriority
{
    public function onCreated(stdClass $event): void
    {
    }
}
