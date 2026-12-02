<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use ImageDock\Core\Event\Attributes\AsImageDockListener;
use stdClass;

#[AsImageDockListener(priority: 200)]
final class RecordingListener
{
    /** @var list<stdClass> */
    private array $receivedEvents = [];

    public function __invoke(stdClass $event): void
    {
        $this->receivedEvents[] = $event;
    }

    /**
     * Returns the events received by the listener.
     *
     * @return list<stdClass>
     */
    public function getReceivedEvents(): array
    {
        return $this->receivedEvents;
    }
}
