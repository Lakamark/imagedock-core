<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support\Application;

use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ReflectionException;

/**
 * Provides shared utilities for application lifecycle event tests.
 */
abstract class ApplicationEventTestCase extends ApplicationTestCase
{
    /**
     * Create a dispatcher with a listener recording events of a given type.
     *
     * @template TEvent of object
     *
     * @param class-string<TEvent> $eventClass The event type to record.
     * @param list<TEvent> $events The collection populated by the listener
     *     whenever a matching event is dispatched.
     * @param-out list<TEvent> $events
     *
     * @return EventDispatcher The configured dispatcher.
     *
     * @throws ReflectionException
     */
    protected function createRecordingDispatcher(
        string $eventClass,
        array &$events,
    ): EventDispatcher {
        $provider = new ListenerProvider();

        $provider->addListener(
            $eventClass,
            static function (object $event) use (&$events): void {
                $events[] = $event;
            },
        );

        return new EventDispatcher($provider);
    }
}
