<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [ // @phpstan-ignore argument.type (Intentionally empty event type.)
    [
        'event' => '',
        'method' => 'onCreated',
    ],
])]
final class InvalidSubscriberWithEmptyEvent
{
    public function onCreated(stdClass $event): void
    {
    }
}
