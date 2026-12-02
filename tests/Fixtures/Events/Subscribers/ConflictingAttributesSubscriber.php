<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockListener;
use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockListener]
#[AsImageDockSubscriber(events: [
    [
        'event' => stdClass::class,
        'method' => 'onCreated',
    ],
])]
final class ConflictingAttributesSubscriber
{
    public function __invoke(stdClass $event): void
    {
    }

    public function onCreated(stdClass $event): void
    {
    }
}
