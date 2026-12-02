<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [ // @phpstan-ignore argument.type (Intentionally invalid priority type.)
    [
        'event' => stdClass::class,
        'method' => 'onCreated',
        'priority' => 'high',
    ],
])]
final class InvalidSubscriberWithPriorityType
{
    public function onCreated(stdClass $event): void
    {
    }
}
