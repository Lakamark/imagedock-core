# Event System

ImageDock provides a lightweight, synchronous event system based on
the [PSR-14 Event Dispatcher standard](https://www.php-fig.org/psr/psr-14/).

The event system allows developers to register listeners and subscribers,
dispatch custom events, react to lifecycle events, and extend application
behavior without introducing direct dependencies between components.

## Design principles

- PSR-14 compatibility.
- Synchronous event dispatching.
- Explicit listener registration.
- Attribute-based listener and subscriber declarations.
- Priority-based execution.
- Listener signature validation.
- Atomic subscriber registration.
- Lifecycle event publication after successful storage operations.
- Separation of event publication and persistence responsibilities.
- Framework independence.

ImageDock does not require a specific framework, dependency injection
container, or application structure.

## Architecture

The event system is composed of the following components:

| Component                    | Responsibility                                          |
|------------------------------|---------------------------------------------------------|
| `EventDispatcher`            | Dispatches events to matching listeners.                |
| `ListenerProvider`           | Registers, selects, and orders listeners.               |
| `ListenerResolver`           | Resolves attribute-based declarations.                  |
| `ListenerValidator`          | Validates listener signatures and event compatibility.  |
| `ListenerSignatureInspector` | Inspects listener parameter declarations.               |
| `EventPublisher`             | Publishes lifecycle events through a shared dispatcher. |
| `AsImageDockListener`        | Declares an invokable event listener.                   |
| `AsImageDockSubscriber`      | Declares multiple event-to-method associations.         |

The resolver, validator, signature inspector, and event publisher
are internal implementation details and are not part of the public API.

The event publisher isolates internal operation components from
the underlying PSR-14 event dispatching contract.

## Event categories

ImageDock supports two categories of events:

| Category         | Description                                                                      |
|------------------|----------------------------------------------------------------------------------|
| Custom events    | Events defined and explicitly dispatched by developers.                          |
| Lifecycle events | Events automatically published by ImageDock after successful storage operations. |

Both categories can use the same event dispatcher, listener provider,
registration methods, and execution ordering.

## Getting started

Create a listener provider and an event dispatcher:

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);
```

Register a listener for an event:

```php
$provider->addListener(
    stdClass::class,
    function (stdClass $event): void {
        // Handle the event.
    },
);
```

Dispatch an event:

```php
$event = new stdClass();

$dispatcher->dispatch($event);
```

The dispatcher executes matching listeners synchronously and returns
the original event instance.

## Registration methods

ImageDock supports three listener registration methods:

- Manual registration through `ListenerProvider::addListener()`.
- Attribute-based registration using `AsImageDockListener`.
- Attribute-based registration using `AsImageDockSubscriber`.

All three methods share the same listener provider, validation rules,
and execution ordering.

Attribute-based registration requires an explicit call to
`ListenerProvider::register()`.

ImageDock does not automatically discover or instantiate listeners.

## Custom events

An event can be any PHP object.

Developers are not required to extend an ImageDock base class
or implement a proprietary event interface.

Events that implement `Psr\EventDispatcher\StoppableEventInterface`
can stop further propagation.

Stopping event propagation does not automatically cancel an
ImageDock operation or roll back a completed storage operation.

## Lifecycle events

ImageDock publishes lifecycle events after successful storage
operations involving original images and named variants.

The following lifecycle events are available:

| Event                   | Published after                                            |
|-------------------------|------------------------------------------------------------|
| `OriginalStoredEvent`   | Successful original storage.                               |
| `OriginalDeletedEvent`  | Successful original and associated variant deletion.       |
| `VariantGeneratedEvent` | Successful variant generation or regeneration and storage. |
| `VariantDeletedEvent`   | Successful individual variant deletion.                    |

Lifecycle events are notifications of completed operations.

Read operations, listing operations, and retrieval of already
stored variants do not publish lifecycle events.

Deleting an original and its associated variants publishes
a single `OriginalDeletedEvent`, without publishing individual
`VariantDeletedEvent` instances.

Exceptions thrown during event dispatch are propagated to the caller.

A listener failure does not automatically roll back an already
completed storage operation.

See [Lifecycle events](lifecycle-events.md) for event properties,
publication guarantees, operation mapping, and limitations.

## Application integration

An event dispatcher can be supplied when creating an
`ImageDockApplication` instance.

```php
use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Original\OriginalStoredEvent;

$provider = new ListenerProvider();

$provider->addListener(
    OriginalStoredEvent::class,
    static function (OriginalStoredEvent $event): void {
        echo "Original stored: {$event->originalId}\n";
    },
);

$dispatcher = new EventDispatcher($provider);

$app = ImageDockApplication::fromConfig(
    config: new ApplicationConfig(
        storageRoot: __DIR__ . '/storage',
    ),
    eventDispatcher: $dispatcher,
);
```

A dispatcher can also be supplied when using a custom storage adapter:

```php
$app = ImageDockApplication::withStorage(
    storage: $storage,
    eventDispatcher: $dispatcher,
);
```

Both application factory methods accept any implementation of
`Psr\EventDispatcher\EventDispatcherInterface`.

When no dispatcher is supplied, ImageDock creates its own
dispatcher with an empty listener provider.

Developers can reuse the same dispatcher for custom events
and ImageDock lifecycle events within the same process.

## Framework integration

The event system can be used independently of the ImageDock
application and integrated into:

- Standalone PHP applications.
- Command-line applications.
- REST APIs.
- Laravel applications.
- Symfony applications.

Framework-specific adapters and bridges can be implemented by
consumers without introducing framework dependencies into
ImageDock Core.

Consumers may share a compatible PSR-14 dispatcher or implement
a bridge between ImageDock and their framework's event system.

## Scope

The event system provides in-process event dispatching.

It does not provide asynchronous execution, message queues,
event persistence, automatic listener discovery, or
communication between separate processes.

Lifecycle events do not provide operation cancellation,
automatic rollback, failure notifications, automatic retries,
or guaranteed event delivery.

Storage adapters and variant generators remain independent
of ImageDock's lifecycle event publication mechanism.

## Further reading

- [Event dispatcher](dispatcher.md)
- [Event listeners](listeners.md)
- [Event subscribers](subscribers.md)
- [Listener priorities](priorities.md)
- [Event propagation](propagation.md)
- [Lifecycle events](lifecycle-events.md)
