<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [ // @phpstan-ignore argument.type (Intentionally missing event declaration.)
    [
        'method' => 'onCreated',
    ],
])]
final class InvalidSubscriberWithoutEvent
{
    public function onCreated(stdClass $event): void
    {
    }
}
