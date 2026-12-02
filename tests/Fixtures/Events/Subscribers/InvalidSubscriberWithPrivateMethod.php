<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use stdClass;

#[AsImageDockSubscriber(events: [
    [
        'event' => stdClass::class,
        'method' => 'onCreated',
    ],
])]
final class InvalidSubscriberWithPrivateMethod
{
    // @phpstan-ignore method.unused (Intentionally inaccessible subscriber method.)
    private function onCreated(stdClass $event): void
    {
    }

    /**
     * @param array<array-key, mixed> $arguments
     */
    public function __call(string $name, array $arguments): void
    {
    }
}
