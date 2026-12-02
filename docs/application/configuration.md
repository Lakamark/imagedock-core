# Application Configuration

`ImageDockApplication` is the public entry point of ImageDock Core.

The application can be configured with local storage, custom storage
adapters, variant definitions, custom variant generators, and an
optional PSR-14 event dispatcher.

## Local Storage Configuration

```php
use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;

$app = ImageDockApplication::fromConfig(
    new ApplicationConfig(
        storageRoot: __DIR__ . '/storage/images',
        originalsDirectory: 'originals',
        variantsDirectory: 'variants',
        engine: 'gd',
    ),
);
```

## Custom Storage

Use `ImageDockApplication::withStorage()` to provide your own
storage adapter.

```php
$app = ImageDockApplication::withStorage(
    storage: $storage,
);
```

The supplied storage adapter must implement
`ImageDock\Core\Contracts\Storage\StorageInterface`.

Custom storage adapters remain independent of the event system.

## Variant Configuration

Variants can be configured using definitions or custom generators.

Explicit generators take precedence over definitions with the
same name.

Variant generators are responsible for generating image contents.
Persistence and lifecycle event publication are coordinated
by ImageDock.

## Event Dispatcher Configuration

Both application factory methods accept an optional
`eventDispatcher` parameter.

The supplied dispatcher must implement
`Psr\EventDispatcher\EventDispatcherInterface`.

### Default Event Dispatcher

When no dispatcher is supplied, ImageDock creates its own
event dispatcher with an empty listener provider.

Existing applications do not need to configure an event
dispatcher to continue using ImageDock.

### Using ImageDock's Event Dispatcher

ImageDock provides a built-in PSR-14 event dispatcher
and listener provider.

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Original\OriginalStoredEvent;

$provider = new ListenerProvider();

$provider->addListener(
    OriginalStoredEvent::class,
    static function (OriginalStoredEvent $event): void {
        printf(
            "Original stored: %s\n",
            $event->originalId,
        );
    },
);

$dispatcher = new EventDispatcher($provider);
```

### Local Storage with an Event Dispatcher

Pass the configured dispatcher to
`ImageDockApplication::fromConfig()`.

```php
use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;

$app = ImageDockApplication::fromConfig(
    config: new ApplicationConfig(
        storageRoot: __DIR__ . '/storage/images',
        originalsDirectory: 'originals',
        variantsDirectory: 'variants',
        engine: 'gd',
    ),
    eventDispatcher: $dispatcher,
);
```

### Custom Storage with an Event Dispatcher

The same dispatcher can be supplied when using a custom
storage adapter.

```php
$app = ImageDockApplication::withStorage(
    storage: $storage,
    eventDispatcher: $dispatcher,
);
```

Lifecycle event publication does not require a specific
storage implementation.

### Using a Custom Event Dispatcher

ImageDock accepts any implementation of the PSR-14
`EventDispatcherInterface`.

Consumers are not required to use ImageDock's built-in
event dispatcher or listener provider.

A compatible dispatcher may be supplied by an external
application, framework, or dependency injection container.

Listener registration and resolution must be configured
according to the selected dispatcher implementation.

### Sharing an Event Dispatcher

The same dispatcher instance can be shared between
ImageDock and an external application.

This allows consumers to dispatch custom events and receive
ImageDock lifecycle events through a common event system
within the same process.

```php
$app = ImageDockApplication::fromConfig(
    config: $config,
    eventDispatcher: $dispatcher,
);

$dispatcher->dispatch($customEvent);
```

ImageDock does not automatically discover listeners,
instantiate subscribers, or configure framework integrations.

Consumers remain responsible for configuring their
event infrastructure.

### Lifecycle Event Behavior

Lifecycle events are published after the corresponding
storage operation reports successful completion.

Event dispatching is synchronous.

Exceptions thrown during event dispatch are propagated
to the application caller without automatically rolling
back completed storage operations.

See [Lifecycle events](../events/lifecycle-events.md)
for publication guarantees, event properties, and limitations.

## Built-in Image Engines

Use `ImageDockApplication::getBuiltInEngineNames()` to list the engine
names recognized by the Core in lexical order. Use `resolveEngine()`
to obtain the engine for a selected name.

```php
$names = ImageDockApplication::getBuiltInEngineNames();
$engine = ImageDockApplication::resolveEngine('gd');
$isAvailable = $engine->isSupported();
```

`resolveEngine()` throws `UnknownEngineException` for an unknown name.
A recognized engine may still be unavailable in the current PHP
environment. Call `isSupported()` to check its runtime availability.

## Related Documentation

- [Configured variants](configured-variants.md)
- [Local storage](../storage/local-storage.md)
- [Custom storage](../storage/custom-storage.md)
- [Managing variants](../variants/managing-variants.md)
- [Event system overview](../events/overview.md)
- [Event dispatcher](../events/dispatcher.md)
- [Event listeners](../events/listeners.md)
- [Event subscribers](../events/subscribers.md)
- [Lifecycle events](../events/lifecycle-events.md)
