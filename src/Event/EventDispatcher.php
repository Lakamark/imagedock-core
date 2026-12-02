<?php

declare(strict_types=1);

namespace ImageDock\Core\Event;

use ImageDock\Core\Attributes\PublicApi;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Dispatches events synchronously to their registered listeners.
 *
 * Delegates listener resolution to a PSR-14 listener provider and
 * invokes the returned listeners in the order provided.
 *
 * Supports both ImageDock events and custom events defined by
 * consuming applications.
 *
 * The dispatcher does not manage listener registration, discovery,
 * or priority resolution.
 */
#[PublicApi]
final readonly class EventDispatcher implements EventDispatcherInterface
{
    /**
     * Creates an event dispatcher with the given listener provider.
     *
     * @param ListenerProviderInterface $listenerProvider
     *     The provider responsible for resolving event listeners.
     */
    public function __construct(
        private ListenerProviderInterface $listenerProvider,
    ) {
    }

    /**
     * Dispatches an event to its resolved listeners.
     *
     * Listeners are invoked synchronously in the order returned
     * by the listener provider.
     *
     * If the event implements StoppableEventInterface, propagation
     * is checked before invoking each listener. No further listeners
     * are invoked once propagation has been stopped.
     *
     * Exceptions and errors thrown by listeners are propagated
     * to the caller without invoking subsequent listeners.
     *
     * @template TEvent of object
     *
     * @param TEvent $event The event to dispatch.
     *
     * @return TEvent The same event instance.
     */
    public function dispatch(object $event): object
    {
        foreach ($this->listenerProvider->getListenersForEvent($event) as $listener) {
            if (
                $event instanceof StoppableEventInterface
                && $event->isPropagationStopped()
            ) {
                break;
            }

            $listener($event);
        }

        return $event;
    }
}
