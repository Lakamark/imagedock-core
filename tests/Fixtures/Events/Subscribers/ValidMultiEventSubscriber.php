<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use Psr\EventDispatcher\StoppableEventInterface;
use stdClass;

#[AsImageDockSubscriber(events: [
    [
        'event' => stdClass::class,
        'method' => 'onCreated',
        'priority' => 100,
    ],
    [
        'event' => StoppableEventInterface::class,
        'method' => 'onStoppable',
    ],
])]
final class ValidMultiEventSubscriber
{
    public function onCreated(stdClass $event): void
    {
    }

    public function onStoppable(
        StoppableEventInterface $event,
    ): void {
    }
}
