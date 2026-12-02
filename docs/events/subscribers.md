# Event Subscribers

An event subscriber is a class that groups multiple event listeners into a single object.

Unlike an invokable listener, a subscriber explicitly declares associations between event types and public methods.

ImageDock provides the `AsImageDockSubscriber` attribute for declaring event subscribers.

## Declaring a subscriber

Use the `AsImageDockSubscriber` attribute to associate event types with subscriber methods.

```php
use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;

#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'onCreated',
    ],
    [
        'event' => ImageDeleted::class,
        'method' => 'onDeleted',
    ],
])]
final class ImageSubscriber
{
    public function onCreated(ImageCreated $event): void
    {
        // Handle image creation.
    }

    public function onDeleted(ImageDeleted $event): void
    {
        // Handle image deletion.
    }
}
```

The subscriber does not need to implement a specific interface or extend an ImageDock base class.

## Registering a subscriber

Subscribers must be registered explicitly with the listener provider.

```php
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();

$provider->register(new ImageSubscriber());
```

ImageDock resolves the subscriber declarations, validates the associated methods, and registers them as individual event
listeners.

The subscriber instance is reused for all its registered methods.

## Event declarations

Each subscriber declaration supports the following fields:

| Field      | Type           | Required | Description                      |
|------------|----------------|----------|----------------------------------|
| `event`    | `class-string` | Yes      | The event class or interface.    |
| `method`   | `string`       | Yes      | The public subscriber method.    |
| `priority` | `int`          | No       | The listener execution priority. |

A subscriber must declare at least one event association.

The default priority is `0`.

## Multiple methods for the same event

A subscriber can associate multiple methods with the same event type.

```php
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'validateMetadata',
        'priority' => 200,
    ],
    [
        'event' => ImageCreated::class,
        'method' => 'recordActivity',
        'priority' => 100,
    ],
    [
        'event' => ImageCreated::class,
        'method' => 'notifyConsumers',
    ],
])]
final class ImageSubscriber
{
    public function validateMetadata(ImageCreated $event): void
    {
        // Validate event metadata.
    }

    public function recordActivity(ImageCreated $event): void
    {
        // Record the activity.
    }

    public function notifyConsumers(ImageCreated $event): void
    {
        // Notify consumers.
    }
}
```

Each declaration represents an independent listener registration.

When an `ImageCreated` event is dispatched, the methods are executed in the following order, assuming propagation is not
interrupted:

1. `validateMetadata()` — priority `200`.
2. `recordActivity()` — priority `100`.
3. `notifyConsumers()` — priority `0`.

## Event interfaces

Subscriber declarations can reference event interfaces instead of concrete event classes.

```php
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageEventInterface::class,
        'method' => 'onImageEvent',
    ],
])]
final class ImageSubscriber
{
    public function onImageEvent(ImageEventInterface $event): void
    {
        // Handle any compatible image event.
    }
}
```

The listener provider selects the registered method whenever the dispatched event implements the declared interface.

## Subscriber method requirements

Each declared subscriber method must:

- Exist on the subscriber class.
- Be public and callable.
- Declare exactly one event parameter.
- Accept the registered event type.
- Not receive the event parameter by reference.
- Not declare a variadic event parameter.

Magic method resolution through `__call()` cannot replace an explicitly declared subscriber method.

Private and protected methods cannot be registered as subscriber methods.

Subscriber methods follow the same signature validation rules as manually registered listeners.

See [Event listeners](listeners.md) for more information.

## Explicit event type resolution

Unlike `AsImageDockListener`, subscriber declarations explicitly identify the event type.

This allows subscriber methods to use broader compatible parameter declarations.

```php
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'onCreated',
    ],
])]
final class ImageSubscriber
{
    public function onCreated(object $event): void
    {
        // Handle the registered event.
    }
}
```

The registered event type remains `ImageCreated`, even though the method accepts any object.

The parameter declaration determines compatibility, not which events are registered.

## Constructor dependencies

Subscribers can receive dependencies through their constructors.

```php
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'onCreated',
    ],
])]
final readonly class ImageSubscriber
{
    public function __construct(
        private Psr\Log\LoggerInterface $logger,
    ) {
    }

    public function onCreated(ImageCreated $event): void
    {
        $this->logger->info('Image created.');
    }
}
```

The consumer creates the subscriber and provides its dependencies before registration.

```php
$provider->register(new ImageSubscriber($logger));
```

The logger is an example of a consumer-provided dependency. PSR-3 is not required by the ImageDock event system.

## Subscriber priorities

Priorities are declared independently for each event-to-method association.

```php
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'onCreated',
        'priority' => 100,
    ],
    [
        'event' => ImageDeleted::class,
        'method' => 'onDeleted',
        'priority' => -100,
    ],
])]
```

Positive, zero, and negative integer priorities are supported.

Subscriber methods share the same execution ordering as manually registered and attribute-based listeners.

See [Listener priorities](priorities.md) for more information.

## Declaration validation

Subscriber declarations are validated during registration.

The following declarations are invalid:

| Invalid declaration             | Reason                                              |
|---------------------------------|-----------------------------------------------------|
| Empty event declarations        | At least one association is required.               |
| Non-array declaration           | Each association must be an array.                  |
| Missing event type              | The `event` field is required.                      |
| Empty or non-string event type  | The event type must be a non-empty string.          |
| Unknown event type              | The event class or interface must exist.            |
| Missing method name             | The `method` field is required.                     |
| Empty or non-string method name | The method name must be a non-empty string.         |
| Unknown method                  | The declared method must exist.                     |
| Inaccessible method             | The declared method must be public and callable.    |
| Invalid priority                | The priority must be an integer.                    |
| Explicit `null` priority        | An explicitly declared priority must be an integer. |
| Incompatible method signature   | The method must accept the registered event type.   |

These validation failures result in an `ImageDock\Core\Exception\Event\EventInvalidArgumentException`.

Omitting the `priority` field is valid and uses the default priority of `0`.

## Conflicting attributes

A class cannot declare both `AsImageDockListener` and `AsImageDockSubscriber`.

```php
#[AsImageDockListener]
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'onCreated',
    ],
])]
final class InvalidSubscriber
{
    public function __invoke(ImageCreated $event): void
    {
    }

    public function onCreated(ImageCreated $event): void
    {
    }
}
```

Attempting to register this class results in an `EventInvalidArgumentException`.

Consumers must choose one attribute-based registration strategy per class.

## Atomic subscriber registration

Subscriber registration is atomic.

All declarations and associated listener signatures must be valid before any listener from the subscriber is added to
the provider.

Consider the following subscriber:

```php
#[AsImageDockSubscriber(events: [
    [
        'event' => ImageCreated::class,
        'method' => 'onCreated',
    ],
    [
        'event' => ImageDeleted::class,
        'method' => 'onDeleted',
    ],
])]
final class InvalidSubscriber
{
    public function onCreated(ImageCreated $event): void
    {
    }

    public function onDeleted(string $event): void
    {
    }
}
```

The first method is valid, but the second method has an incompatible parameter type.

```php
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;

try {
    $provider->register(new InvalidSubscriber());
} catch (EventInvalidArgumentException $exception) {
    // Handle the registration failure.
}
```

Neither method is registered.

Previously registered listeners and subscribers remain unchanged.

Atomic registration applies to listener registration only. It does not provide transactional event execution or
automatic rollback of listener side effects.

## Listeners and subscribers

Both registration strategies use the same event infrastructure.

| Feature                  | Listener                      | Subscriber                     |
|--------------------------|-------------------------------|--------------------------------|
| Attribute                | `AsImageDockListener`         | `AsImageDockSubscriber`        |
| Entry point              | `__invoke()`                  | Declared public methods        |
| Event type resolution    | Automatic                     | Explicit                       |
| Multiple event types     | Supported through union types | Supported through declarations |
| Multiple methods         | No                            | Yes                            |
| Priority                 | Per listener                  | Per declaration                |
| Constructor dependencies | Supported                     | Supported                      |
| Explicit registration    | Required                      | Required                       |

Choose an invokable listener for an individual event-handling responsibility.

Choose a subscriber when multiple related event-handling responsibilities belong to the same class.

## Public API

The `AsImageDockSubscriber` attribute is part of the ImageDock public API.

Subscribers are registered through `ListenerProvider::register()`.

Attribute resolution and declaration validation are internal implementation details.

## Further reading

- [Event system overview](overview.md)
- [Event dispatcher](dispatcher.md)
- [Event listeners](listeners.md)
- [Listener priorities](priorities.md)
- [Event propagation](propagation.md)
