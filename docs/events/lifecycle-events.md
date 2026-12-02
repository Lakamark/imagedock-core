# Lifecycle Events

ImageDock publishes lifecycle events when original images and named
variants are successfully stored, generated, or deleted.

These events allow applications to react to completed operations without
modifying ImageDock's internal components or storage implementations.

Lifecycle events use the same PSR-14 event system as custom application
events.

## Available Events

| Event                   | Published after                                                   |
|-------------------------|-------------------------------------------------------------------|
| `OriginalStoredEvent`   | An original is successfully stored.                               |
| `OriginalDeletedEvent`  | An original and its associated variants are successfully deleted. |
| `VariantGeneratedEvent` | A variant is successfully generated or regenerated and stored.    |
| `VariantDeletedEvent`   | An individual variant is successfully deleted.                    |

All lifecycle events are public, final, readonly classes.

## Configuring the Event Dispatcher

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

The application also accepts a dispatcher when using a custom
storage implementation:

```php
$app = ImageDockApplication::withStorage(
    storage: $storage,
    eventDispatcher: $dispatcher,
);
```

Any dispatcher implementing
`Psr\EventDispatcher\EventDispatcherInterface` can be supplied.

When no dispatcher is provided, ImageDock creates its own dispatcher
with an empty listener provider.

## Original Events

### OriginalStoredEvent

Namespace:

```php
ImageDock\Core\Event\Original\OriginalStoredEvent
```

Published after an original image has been successfully persisted
by the configured storage adapter.

This event is published by:

- `storeOriginal()`
- `storeOriginalFromFile()`

Calling `storeOriginalFromFile()` publishes the event only once.

#### Event Properties

| Property     | Type          | Description                                     |
|--------------|---------------|-------------------------------------------------|
| `originalId` | `string`      | The identifier assigned to the stored original. |
| `image`      | `StoredImage` | The stored image content and media type.        |

The image is included in the event so listeners do not need to
retrieve it again from storage.

#### Example

```php
use ImageDock\Core\Event\Original\OriginalStoredEvent;

$provider->addListener(
    OriginalStoredEvent::class,
    static function (OriginalStoredEvent $event): void {
        printf(
            "Stored original %s (%s, %d bytes)\n",
            $event->originalId,
            $event->image->mediaType,
            strlen($event->image->bytes),
        );
    },
);
```

The event is not published when image validation or storage fails.

### OriginalDeletedEvent

Namespace:

```php
ImageDock\Core\Event\Original\OriginalDeletedEvent
```

Published after the storage adapter reports successful deletion
of an original and all its associated variants.

This event is published by `deleteOriginal()` when the storage
operation returns `true`.

#### Event Properties

| Property     | Type     | Description                             |
|--------------|----------|-----------------------------------------|
| `originalId` | `string` | The identifier of the deleted original. |

#### Example

```php
use ImageDock\Core\Event\Original\OriginalDeletedEvent;

$provider->addListener(
    OriginalDeletedEvent::class,
    static function (OriginalDeletedEvent $event): void {
        echo "Original deleted: {$event->originalId}\n";
    },
);
```

No event is published when the storage operation returns `false`
or throws an exception.

### Cascade Deletion

Deleting an original also deletes its associated stored variants,
including variants that no longer have a configured generator.

A successful cascade deletion publishes a single
`OriginalDeletedEvent`.

Individual `VariantDeletedEvent` instances are not published
for variants removed during cascade deletion.

Applications maintaining external references or indexes should
handle `OriginalDeletedEvent` as the deletion of the original
and all its associated variants.

## Variant Events

### VariantGeneratedEvent

Namespace:

```php
ImageDock\Core\Event\Variant\VariantGeneratedEvent
```

Published after a variant has been successfully generated
and persisted.

This event is published by:

- `getOrGenerateVariant()` when generation is required.
- `regenerateVariant()` after successful generation and storage.

Generation and regeneration use the same event class.

Retrieving an already stored variant does not publish this event.

#### Event Properties

| Property      | Type          | Description                                 |
|---------------|---------------|---------------------------------------------|
| `originalId`  | `string`      | The identifier of the associated original.  |
| `variantName` | `string`      | The name identifying the generated variant. |
| `image`       | `StoredImage` | The generated and stored image.             |

#### Example

```php
use ImageDock\Core\Event\Variant\VariantGeneratedEvent;

$provider->addListener(
    VariantGeneratedEvent::class,
    static function (VariantGeneratedEvent $event): void {
        printf(
            "Variant generated: %s/%s (%s)\n",
            $event->originalId,
            $event->variantName,
            $event->image->mediaType,
        );
    },
);
```

The event is not published when:

- The requested variant has no configured generator.
- The associated original cannot be retrieved.
- Variant generation fails.
- Variant persistence fails.
- An existing variant is returned without generation.

### VariantDeletedEvent

Namespace:

```php
ImageDock\Core\Event\Variant\VariantDeletedEvent
```

Published after the successful deletion of an individual
named variant.

This event is published by `deleteVariant()` when the storage
operation returns `true`.

#### Event Properties

| Property      | Type     | Description                                |
|---------------|----------|--------------------------------------------|
| `originalId`  | `string` | The identifier of the associated original. |
| `variantName` | `string` | The name of the deleted variant.           |

#### Example

```php
use ImageDock\Core\Event\Variant\VariantDeletedEvent;

$provider->addListener(
    VariantDeletedEvent::class,
    static function (VariantDeletedEvent $event): void {
        printf(
            "Variant deleted: %s/%s\n",
            $event->originalId,
            $event->variantName,
        );
    },
);
```

No event is published when the storage operation returns `false`
or throws an exception.

This event is not published during original cascade deletion.

## Operation and Event Mapping

| Application Method            | Lifecycle Event                               |
|-------------------------------|-----------------------------------------------|
| `storeOriginal()`             | `OriginalStoredEvent`                         |
| `storeOriginalFromFile()`     | `OriginalStoredEvent`                         |
| `getOriginal()`               | None                                          |
| `listOriginals()`             | None                                          |
| `deleteOriginal()`            | `OriginalDeletedEvent` on successful deletion |
| `getVariant()`                | None                                          |
| `getOrGenerateVariant()`      | `VariantGeneratedEvent` only when generated   |
| `regenerateVariant()`         | `VariantGeneratedEvent`                       |
| `listVariants()`              | None                                          |
| `deleteVariant()`             | `VariantDeletedEvent` on successful deletion  |
| `getConfiguredVariantNames()` | None                                          |

Read operations, listing operations, and configuration queries
do not publish lifecycle events.

## Publication Guarantees

ImageDock publishes lifecycle events after the corresponding
storage operation reports successful completion.

The general execution sequence is:

1. Validate the operation inputs.
2. Retrieve or generate image contents when required.
3. Execute the storage operation.
4. Publish the lifecycle event.
5. Return the operation result.

If an operation fails before event publication, its corresponding
lifecycle event is not published.

The persistence guarantees depend on the configured storage
implementation and its storage contract.

Lifecycle events do not provide additional storage durability
or transactional guarantees.

## Listener Execution

Lifecycle events are dispatched synchronously.

Listeners can be registered using:

- Manual listener registration.
- Attribute-based listener registration.
- Attribute-based subscriber registration.

When using ImageDock's built-in listener provider and dispatcher,
lifecycle listeners follow the same matching, priority, and
execution rules as custom event listeners.

## Listener Exceptions

Exceptions thrown during event dispatch are propagated to the caller.

Because lifecycle events are published after successful persistence,
a listener failure does not roll back the completed storage operation.

For example, if an `OriginalStoredEvent` listener throws an exception:

1. The original has already been stored.
2. Event dispatch is interrupted.
3. The exception is propagated to the caller.
4. The stored original is not automatically deleted.

The caller may therefore receive an exception even though the
underlying storage operation has completed successfully.

For original storage, this also means that the generated original
identifier may not be returned to the caller.

The same principle applies to variant generation and deletion
operations.

Applications should account for this behavior when implementing
error handling, retries, and external synchronization.

## Concurrency

Concurrent calls to `getOrGenerateVariant()` may generate
and persist the same logical variant more than once.

Each successful generation operation may publish its own
`VariantGeneratedEvent`.

ImageDock does not guarantee exactly-once generation or
exactly-once event delivery across concurrent processes.

Listeners performing external synchronization should consider
idempotent processing where appropriate.

## Custom Storage and Generators

Storage adapters and variant generators are not responsible
for publishing ImageDock lifecycle events.

ImageDock's operation components coordinate generation,
persistence, deletion, and event publication.

Custom implementations should focus on their respective contracts:

- `StorageInterface`
- `StorageListingInterface`
- `VariantGeneratorInterface`

This separation allows custom storage adapters and generators
to operate independently of the event system.

Calling a storage adapter or variant generator directly does
not automatically publish ImageDock lifecycle events.

## Limitations

Lifecycle events are notifications of completed operations.

They do not provide:

- Pre-operation validation hooks.
- Operation cancellation.
- Failure events.
- Automatic rollback.
- Automatic event retries.
- Persistent event queues.
- Guaranteed event delivery across processes.

Applications requiring these capabilities must implement
their own coordination or integration mechanisms.

## Related Documentation

- [Event System Overview](overview.md)
- [Event Dispatcher](dispatcher.md)
- [Event Listeners](listeners.md)
- [Event Subscribers](subscribers.md)
- [Listener Priorities](priorities.md)
- [Event Propagation](propagation.md)
