<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [ // @phpstan-ignore argument.type (Intentionally invalid method type.)
    [
        'event' => stdClass::class,
        'method' => 123,
    ],
])]
final class InvalidSubscriberWithMethodType
{
}
