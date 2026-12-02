<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [
    [
        'event' => stdClass::class,
        'method' => 'onUnknown',
    ],
])]
final class InvalidSubscriberWithUnknownMethod
{
}
