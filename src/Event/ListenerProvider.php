<?php

declare(strict_types=1);

namespace ImageDock\Core\Event;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use Psr\EventDispatcher\ListenerProviderInterface;
use ReflectionException;

/**
 * Registers and resolves listeners for dispatched events.
 *
 * Supports manual listener registration without requiring
 * framework-specific dependencies.
 */
#[PublicApi]
final class ListenerProvider implements ListenerProviderInterface
{
    /**
     * @var list<array{
     *     eventClasses: non-empty-list<class-string>,
     *     listener: callable,
     *     priority: int
     * }>
     */
    private array $listeners = [];

    /**
     * Registers an attributed listener or subscriber.
     *
     * @param object $listener The instance to register.
     *
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    public function register(object $listener): void
    {
        $resolver = new ListenerResolver();
        $registrations = [];

        foreach ($resolver->resolve($listener) as $registration) {
            $registrations[] = $this->prepareRegistration(
                $registration['eventClasses'],
                $registration['listener'],
                $registration['priority'],
            );
        }

        $this->listeners = [
            ...$this->listeners,
            ...$registrations,
        ];
    }

    /**
     * Registers a listener for the specified event class or interface.
     *
     * Higher priority values are executed first.
     * Listeners with equal priorities retain their registration order.
     *
     * @template TEvent of object
     *
     * @param class-string<TEvent> $eventClass The event type.
     * @param callable(TEvent): mixed $listener The listener to register.
     * @param int $priority The listener execution priority.
     *
     * @throws EventInvalidArgumentException If the event type does not exist.
     * @throws ReflectionException
     */
    public function addListener(
        string $eventClass,
        callable $listener,
        int $priority = 0,
    ): void {
        $this->addListenerForEvents(
            [$eventClass],
            $listener,
            $priority,
        );
    }

    /**
     * Registers a listener for multiple event types.
     *
     * The listener is selected only once per registration,
     * even when an event matches multiple registered types.
     *
     * @template TEvent of object
     * @param list<class-string<TEvent>> $eventClasses The event types.
     * @param callable(TEvent): mixed $listener The listener to register.
     * @param int $priority The listener execution priority.
     *
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    public function addListenerForEvents(
        array $eventClasses,
        callable $listener,
        int $priority = 0,
    ): void {
        $this->listeners[] = $this->prepareRegistration(
            $eventClasses,
            $listener,
            $priority,
        );
    }

    /**
     * Returns registered listeners compatible with the given event.
     *
     * Listeners are ordered by descending priority. Listeners with
     * equal priorities retain their registration order.
     *
     * @param object $event The event being dispatched.
     *
     * @return iterable<callable> The matching listeners.
     */
    public function getListenersForEvent(object $event): iterable
    {
        $listeners = array_filter(
            $this->listeners,
            static fn (array $registration): bool => array_any(
                $registration['eventClasses'],
                static fn (string $eventClass): bool =>
                    $event instanceof $eventClass,
            ),
        );

        usort(
            $listeners,
            static fn (array $first, array $second): int =>
                $second['priority'] <=> $first['priority'],
        );

        foreach ($listeners as $registration) {
            yield $registration['listener'];
        }
    }

    /**
     * Validates and prepares a listener registration.
     *
     * @template TEvent of object
     * @param list<class-string<TEvent>> $eventClasses The event types.
     * @param callable(TEvent): mixed $listener The listener to register.
     * @param int $priority The listener execution priority.
     * @return array{
     *     eventClasses: non-empty-list<class-string>,
     *     listener: callable,
     *     priority: int
     * }
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    private function prepareRegistration(
        array $eventClasses,
        callable $listener,
        int $priority,
    ): array {
        if ($eventClasses === []) {
            throw new EventInvalidArgumentException(
                'At least one event type must be provided.',
            );
        }

        $validator = new ListenerValidator();

        foreach ($eventClasses as $eventClass) {
            if (!class_exists($eventClass) && !interface_exists($eventClass)) {
                throw new EventInvalidArgumentException(
                    sprintf('Invalid event type "%s".', $eventClass),
                );
            }

            $validator->validate($eventClass, $listener);
        }

        return [
            'eventClasses' => $eventClasses,
            'listener' => $listener,
            'priority' => $priority,
        ];
    }
}
