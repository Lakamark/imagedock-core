<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [ // @phpstan-ignore argument.type (Intentionally invalid event type.)
    [
        'event' => 123,
        'method' => 'onCreated',
    ],
])]
final class InvalidSubscriberWithEventType
{
    public function onCreated(stdClass $event): void
    {
    }
}
