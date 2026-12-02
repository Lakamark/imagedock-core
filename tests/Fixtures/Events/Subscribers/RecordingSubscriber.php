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
final class RecordingSubscriber
{
    /** @var list<object> */
    private array $receivedEvents = [];

    public function onCreated(stdClass $event): void
    {
        $this->receivedEvents[] = $event;
    }

    public function onStoppable(StoppableEventInterface $event): void
    {
        $this->receivedEvents[] = $event;
    }

    /**
     * Returns the events received by the subscriber.
     *
     * @return list<object>
     */
    public function getReceivedEvents(): array
    {
        return $this->receivedEvents;
    }
}
