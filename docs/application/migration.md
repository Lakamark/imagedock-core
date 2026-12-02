## Event System Integration

**Change type:** Backward-compatible feature

**Affected class:** `ImageDock\Core\Application\ImageDockApplication`

### Overview

ImageDock now supports lifecycle event publication through
the PSR-14 Event Dispatcher standard.

Both supported application factory methods accept an optional
`eventDispatcher` parameter.

Existing consumers are not required to configure an event
dispatcher or register event listeners.

When no dispatcher is supplied, ImageDock creates its own
dispatcher with an empty listener provider.

### Existing Integrations

Existing initialization patterns remain supported:

```php
$application = ImageDockApplication::withStorage(
    $storage,
    $variantGenerators,
);
```

```php
$application = ImageDockApplication::fromConfig($config);
```

No initialization changes are required to continue using
these factory methods.

### Enabling Lifecycle Event Listeners

Consumers who want to react to ImageDock lifecycle events
can configure and supply a PSR-14 event dispatcher.

```php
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

$application = ImageDockApplication::withStorage(
    storage: $storage,
    variantGenerators: $variantGenerators,
    eventDispatcher: $dispatcher,
);
```

The same dispatcher can be supplied when using
configuration-oriented initialization:

```php
$application = ImageDockApplication::fromConfig(
    config: $config,
    eventDispatcher: $dispatcher,
);
```

Consumers may also provide their own implementation of
`Psr\EventDispatcher\EventDispatcherInterface`.

### Exception Handling Considerations

Consumers enabling lifecycle event listeners should review
their operation error handling.

Lifecycle events are dispatched after the corresponding
storage operation reports successful completion.

Exceptions thrown during event dispatch are propagated
to the caller.

A listener failure does not automatically roll back
a completed storage operation.

Consequently, an operation may throw an exception even
though its storage changes have already been applied.

Consumers should account for this behavior when implementing
retry mechanisms, error reporting, and external synchronization.

### Custom Extension Compatibility

Existing storage adapters and variant generators do not
need to implement event dispatching capabilities.

Lifecycle event publication is coordinated internally
by ImageDock.

The signatures of `StorageInterface`,
`StorageListingInterface`, and `VariantGeneratorInterface`
remain unchanged.

See the following documentation for additional information:

- [Event System Overview](../events/overview.md)
- [Lifecycle Events](../events/lifecycle-events.md)
- [Application Configuration](configuration.md)
