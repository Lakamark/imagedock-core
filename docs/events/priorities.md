# Listener Priorities

ImageDock uses integer priorities to determine the execution order of event listeners.

Priorities apply consistently across all supported registration methods.

## Priority rules

The listener provider follows these ordering rules:

- Higher priority values are executed first.
- Lower priority values are executed later.
- The default priority is `0`.
- Positive and negative integer priorities are supported.
- Listeners with equal priorities retain their registration order.

Priorities determine execution order, not event compatibility.

Only listeners matching the dispatched event participate in the execution sequence.

## Manual listener priorities

The `addListener()` method accepts an optional priority argument.

```php
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();

$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        // Execute before default-priority listeners.
    },
    100,
);
```

The same priority mechanism applies to `addListenerForEvents()`.

```php
$provider->addListenerForEvents(
    [
        ImageCreated::class,
        ImageDeleted::class,
    ],
    function (object $event): void {
        // Handle either event type.
    },
    100,
);
```

The priority applies to the entire registration, regardless of which registered event type matches.

## Attribute-based listener priorities

The `AsImageDockListener` attribute accepts an optional priority argument.

```php
use ImageDock\Core\Event\Attributes\AsImageDockListener;

#[AsImageDockListener(priority: 100)]
final class ImageListener
{
    public function __invoke(ImageCreated $event): void
    {
        // Handle the event.
    }
}
```

Register the listener instance:

```php
$provider->register(new ImageListener());
```

If the priority argument is omitted, the listener uses priority `0`.

## Subscriber priorities

The `AsImageDockSubscriber` attribute allows each event-to-method association to declare its own priority.

```php
use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;

#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'prepare',
        'priority' => 200,
    ],
    [
        'event' => ImageCreated::class,
        'method' => 'process',
    ],
    [
        'event' => ImageCreated::class,
        'method' => 'finalize',
        'priority' => -100,
    ],
])]
final class ImageSubscriber
{
    public function prepare(ImageCreated $event): void
    {
    }

    public function process(ImageCreated $event): void
    {
    }

    public function finalize(ImageCreated $event): void
    {
    }
}
```

Each subscriber declaration is treated as an independent listener registration.

The resulting execution order is:

| Method       | Priority | Execution order |
|--------------|---------:|----------------:|
| `prepare()`  |      200 |               1 |
| `process()`  |        0 |               2 |
| `finalize()` |     -100 |               3 |

## Global execution ordering

All registration methods share the same priority system.

Manual listeners, attributed listeners, and subscriber methods are not grouped into separate execution sequences.

For example:

| Registration        | Priority | Execution order |
|---------------------|---------:|----------------:|
| Manual listener     |      200 |               1 |
| Subscriber method   |      100 |               2 |
| Attributed listener |       50 |               3 |
| Manual listener     |        0 |               4 |
| Subscriber method   |     -100 |               5 |

The registration method does not influence execution priority.

## Equal priorities

When multiple matching listeners have the same priority, ImageDock preserves their registration order.

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);

$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        echo 'First';
    },
    100,
);

$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        echo 'Second';
    },
    100,
);

$dispatcher->dispatch(new stdClass());
```

The output is:

```text
FirstSecond
```

This guarantee also applies across different registration methods.

For subscriber methods with equal priorities, their relative registration order follows the order of their declarations.

## Recommended priority conventions

Consumers may establish their own priority conventions according to their application requirements.

The following values illustrate a possible convention:

| Priority | Example responsibility       |
|---------:|------------------------------|
|      200 | Preliminary event processing |
|      100 | High-priority processing     |
|        0 | Standard event handling      |
|     -100 | Logging and notifications    |
|     -200 | Final event processing       |

These values are examples only.

ImageDock does not reserve specific priority values or assign predefined responsibilities to priority ranges.

## Priority and event propagation

A higher priority does not guarantee that a listener will be executed.

A listener may not be invoked if:

- The event does not match its registered event types.
- Event propagation has already been stopped.
- A previously executed listener throws an exception or an error.

Priority determines the relative execution order of matching listeners, but does not override event propagation rules.

See [Event propagation](propagation.md) for more information.

## Priority and operation lifecycle

Listener priorities control execution order within a single event dispatch.

They do not determine the order of separate events or control the lifecycle of ImageDock operations.

A negative priority does not guarantee execution after an image operation has completed.

Similarly, a positive priority does not automatically execute a listener before an image operation begins.

The timing of an event depends on where and when it is dispatched.

## Architectural responsibilities

The `ListenerProvider` is responsible for:

- Selecting compatible listeners.
- Sorting matching listeners by descending priority.
- Preserving registration order for equal priorities.

The `EventDispatcher` executes listeners in the order supplied by its listener provider.

The dispatcher does not calculate priorities or reorder listeners.

When using a custom PSR-14 listener provider, execution ordering depends on that provider's implementation.

## Further reading

- [Event system overview](overview.md)
- [Event dispatcher](dispatcher.md)
- [Event listeners](listeners.md)
- [Event subscribers](subscribers.md)
- [Event propagation](propagation.md)
