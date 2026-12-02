# Event Dispatcher

The `EventDispatcher` is responsible for dispatching events to matching listeners.

It implements `Psr\EventDispatcher\EventDispatcherInterface` and follows
the [PSR-14 Event Dispatcher standard](https://www.php-fig.org/psr/psr-14/).

## Creating a dispatcher

The dispatcher requires a listener provider implementing `Psr\EventDispatcher\ListenerProviderInterface`.

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);
```

ImageDock provides its own listener provider, but the dispatcher can also work with other PSR-14 compatible listener
providers.

## Dispatching events

The `dispatch()` method accepts any PHP object.

```php
$event = new stdClass();

$result = $dispatcher->dispatch($event);
```

The returned object is always the original event instance when dispatching completes successfully.

```php
$result === $event; // true
```

Events do not need to implement an ImageDock-specific interface or extend a base class.

## Execution lifecycle

When an event is dispatched, the dispatcher:

1. Requests matching listeners from the listener provider.
2. Checks whether propagation has been stopped before invoking each listener.
3. Invokes each listener with the original event instance.
4. Returns the original event instance after dispatching completes.

The dispatcher executes listeners in the order provided by the listener provider.

It does not resolve attributes, validate listener signatures, or calculate listener priorities.

## Synchronous execution

All listeners are executed synchronously within the current PHP process.

```php
$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        $event->processed = true;
    },
);

$event = new stdClass();

$dispatcher->dispatch($event);

echo $event->processed; // 1
```

Changes made to a mutable event by a listener are visible to subsequent listeners and to the caller.

## Listener return values

The dispatcher ignores listener return values.

Although PSR-14 recommends declaring listeners with a `void` return type, ImageDock does not require it.

```php
$provider->addListener(
    stdClass::class,
    function (stdClass $event): bool {
        return false;
    },
);
```

Returning `false`, `null`, or any other value does not stop event propagation.

## Events without listeners

Dispatching an event without matching listeners is valid.

The dispatcher returns the original event instance without invoking any listeners.

## Stoppable events

Events implementing `Psr\EventDispatcher\StoppableEventInterface` can prevent subsequent listeners from being executed.

The dispatcher checks `isPropagationStopped()` before invoking each listener.

If propagation has already been stopped, no listeners are invoked.

See [Event propagation](propagation.md) for more information.

## Exception handling

If a listener throws an exception or an error, the dispatcher:

- Interrupts listener execution.
- Does not invoke subsequent listeners.
- Propagates the original exception or error to the caller.

The dispatcher does not suppress, wrap, or replace listener exceptions.

```php
$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        throw new RuntimeException('Listener execution failed.');
    },
);

try {
    $dispatcher->dispatch(new stdClass());
} catch (RuntimeException $exception) {
    // Handle the listener exception.
}
```

The caller is responsible for handling failures.

The dispatcher does not automatically roll back changes made by previously executed listeners.

## Public API

The `EventDispatcher` class is part of the ImageDock public API.

| Method                                                     | Description                                                                           |
|------------------------------------------------------------|---------------------------------------------------------------------------------------|
| `__construct(ListenerProviderInterface $listenerProvider)` | Creates a dispatcher using the provided listener provider.                            |
| `dispatch(object $event): object`                          | Dispatches an event and returns the original event instance on successful completion. |

## Responsibilities

The dispatcher is responsible for:

- Invoking listeners synchronously.
- Preserving the execution order provided by the listener provider.
- Respecting stoppable events.
- Propagating listener exceptions and errors.
- Returning the original event instance.

Listener registration, signature validation, attribute resolution, and priority management are delegated to other
components.

## Further reading

- [Event system overview](overview.md)
- [Event listeners](listeners.md)
- [Event subscribers](subscribers.md)
- [Listener priorities](priorities.md)
- [Event propagation](propagation.md)
