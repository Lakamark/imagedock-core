# Event Listeners

An event listener is a callable that receives an event object and performs an action in response to that event.

ImageDock supports manual and attribute-based listener registration through the `ListenerProvider`.

## Manual registration

Use `ListenerProvider::addListener()` to register a callable for a specific event class or interface.

```php
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();

$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        // Handle the event.
    },
);
```

Manual registration supports:

- Closures.
- Named functions.
- Public instance methods.
- Public static methods.
- Invokable objects.

### Registering multiple event types

The `addListenerForEvents()` method registers a single listener for multiple event types.

```php
use Psr\EventDispatcher\StoppableEventInterface;

$provider->addListenerForEvents(
    [
        stdClass::class,
        StoppableEventInterface::class,
    ],
    function (object $event): void {
        // Handle the event.
    },
);
```

At least one event type must be provided.

When an event matches multiple types within the same registration, the listener is selected only once.

Separate registrations remain independent. Registering the same callable multiple times may result in multiple
invocations.

## Attribute-based registration

The `AsImageDockListener` attribute marks an invokable class as an ImageDock event listener.

```php
use ImageDock\Core\Event\Attributes\AsImageDockListener;

#[AsImageDockListener]
final class ImageListener
{
    public function __invoke(stdClass $event): void
    {
        // Handle the event.
    }
}
```

Register the listener instance explicitly:

```php
$provider->register(new ImageListener());
```

ImageDock resolves the event type from the parameter declaration of the `__invoke()` method.

The attribute does not automatically register or instantiate the listener.

### Constructor dependencies

Listeners can declare their own constructor dependencies.

```php
#[AsImageDockListener]
final readonly class ImageListener
{
    public function __construct(
        private Psr\Log\LoggerInterface $logger,
    ) {
    }

    public function __invoke(stdClass $event): void
    {
        $this->logger->info('Event received.');
    }
}
```

The consumer is responsible for creating the listener instance and providing its dependencies.

```php
$provider->register(new ImageListener($logger));
```

ImageDock does not require or provide a dependency injection container for listener registration.

The logger in this example is supplied by the consumer. PSR-3 is not required by the ImageDock event system.

## Automatic event type resolution

Attribute-based listeners must declare an event parameter from which ImageDock can resolve one or more event types.

### Concrete classes

```php
public function __invoke(ImageCreated $event): void
{
}
```

### Interfaces

```php
public function __invoke(ImageEventInterface $event): void
{
}
```

### Union types

```php
public function __invoke(
    ImageCreated|ImageDeleted $event,
): void {
}
```

Each member of the union must represent a resolvable class or interface.

### Nullable types

```php
public function __invoke(?ImageCreated $event): void
{
}
```

The resolved event type is `ImageCreated`. The dispatcher only accepts objects and never dispatches `null`.

### Relative types

The `self` and `parent` types are resolved within their declaration scope when they refer to valid event classes.

### Unsupported automatic resolution

The following parameter declarations cannot be used for automatic event type resolution:

| Parameter declaration              | Reason                                              |
|------------------------------------|-----------------------------------------------------|
| Untyped parameter                  | No explicit event type.                             |
| `mixed`                            | No specific event type.                             |
| `object`                           | No specific event type.                             |
| Scalar types                       | Not event classes or interfaces.                    |
| Unions containing scalar types     | Not all members represent event types.              |
| Intersection types                 | Automatic intersection resolution is not supported. |
| DNF types containing intersections | Automatic intersection resolution is not supported. |

Manual registration can be used when the listener signature is compatible with an explicitly registered event type.

## Listener signature validation

Every listener must declare exactly one event parameter.

The event parameter must not be:

- Passed by reference.
- Variadic.
- Incompatible with the registered event type.

### Compatible parameter types

Manual registration supports broader parameter declarations when they are compatible with the registered event type.

```php
$provider->addListener(
    ImageCreated::class,
    function (object $event): void {
        // Handle the event.
    },
);
```

Supported declarations include:

- Untyped parameters.
- `mixed`.
- `object`.
- Compatible concrete classes.
- Compatible parent classes.
- Compatible interfaces.
- Compatible union types.
- Compatible intersection types.
- Compatible DNF types.

Compatibility is validated during registration rather than during event dispatching.

### Invalid signatures

A listener without an event parameter is invalid:

```php
function (): void
{
}
```

A listener with multiple parameters is invalid:

```php
function (object $event, string $context): void
{
}
```

A listener accepting an incompatible event type is invalid:

```php
$provider->addListener(
    ImageCreated::class,
    function (string $event): void {
    },
);
```

Invalid listener signatures are rejected with `ImageDock\Core\Exception\Event\EventInvalidArgumentException`.

## Return types

ImageDock recommends declaring listeners with a `void` return type, following PSR-14 recommendations.

However, a `void` return type is not required.

Listener return values are ignored by the dispatcher and do not affect event propagation.

## Event matching

Listeners can receive events through class inheritance and interface implementation.

For example, consider the following event declarations:

```php
interface ImageEventInterface
{
}

final class ImageCreated implements ImageEventInterface
{
}
```

Registering a listener for `ImageEventInterface` allows it to receive instances of `ImageCreated`:

```php
$provider->addListener(
    ImageEventInterface::class,
    function (ImageEventInterface $event): void {
        // Handle any matching image event.
    },
);

$dispatcher->dispatch(new ImageCreated());
```

The listener provider selects listeners using PHP object type compatibility.

## Listener priorities

Manual registration accepts an optional priority argument:

```php
$provider->addListener(
    ImageCreated::class,
    function (ImageCreated $event): void {
    },
    100,
);
```

Attribute-based listeners declare their priority through the attribute:

```php
#[AsImageDockListener(priority: 100)]
final class ImageListener
{
    public function __invoke(ImageCreated $event): void
    {
    }
}
```

The default priority is `0`.

Higher priorities are executed first. Listeners with equal priorities retain their registration order.

See [Listener priorities](priorities.md) for more information.

## Registration validation

ImageDock validates event types and listener signatures before adding a registration to the listener provider.

If validation fails, the invalid registration is not added.

Existing registrations remain unchanged.

Attribute-based declarations are resolved during registration. Attribute reflection is not performed during event
dispatching.

## Public API

| Method                   | Description                                              |
|--------------------------|----------------------------------------------------------|
| `addListener()`          | Registers a callable for one event type.                 |
| `addListenerForEvents()` | Registers a callable for multiple event types.           |
| `register()`             | Registers an attributed listener or subscriber instance. |
| `getListenersForEvent()` | Returns matching listeners in execution order.           |

The `ListenerProvider` and `AsImageDockListener` classes are part of the ImageDock public API.

The listener resolver, validator, and signature inspector are internal implementation details.

## Further reading

- [Event system overview](overview.md)
- [Event dispatcher](dispatcher.md)
- [Event subscribers](subscribers.md)
- [Listener priorities](priorities.md)
- [Event propagation](propagation.md)
