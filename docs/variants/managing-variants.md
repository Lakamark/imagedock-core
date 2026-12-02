# Managing Variants

A named variant represents a transformed version of
an original image.

Successful variant generation, regeneration, and individual
deletion operations publish lifecycle events through the
configured event dispatcher.

## Configure a Variant

```php
use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Variant\FitMode;
use ImageDock\Core\Variant\OutputFormat;

$app = ImageDockApplication::fromConfig(
    config: new ApplicationConfig(
        storageRoot: __DIR__ . '/storage/images',
        engine: 'gd',
    ),
    variantDefinitions: [
        'thumbnail' => new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            mode: FitMode::Contain,
            outputFormat: OutputFormat::WebP,
            quality: 80,
        ),
    ],
);
```

Configuring a variant does not generate or persist an image
and does not publish a lifecycle event.

## Retrieve or Generate a Variant

```php
$thumbnail = $app->getOrGenerateVariant(
    $originalId,
    'thumbnail',
);
```

This method requires a configured generator for the
requested variant name, even when the variant already exists.

If the variant already exists, it returns the stored image.
Otherwise, it generates, stores, and returns the variant.

### Lifecycle Event Behavior

A `VariantGeneratedEvent` is published only when a variant
has been generated and successfully persisted.

Returning an existing stored variant does not publish
a lifecycle event.

No lifecycle event is published if generator resolution,
original retrieval, image generation, or variant storage fails.

### Concurrent Generation

Concurrent requests may independently generate and persist
the same named variant.

Each successful generation and persistence operation may
publish its own `VariantGeneratedEvent`.

ImageDock does not guarantee exactly-once generation or
event delivery across concurrent processes.

## Retrieve a Stored Variant

```php
$thumbnail = $app->getVariant(
    $originalId,
    'thumbnail',
);
```

Returns a `StoredImage` instance or `null` when the
variant is absent.

This operation does not require a configured generator.

Retrieving a stored variant does not publish a lifecycle event.

## List Stored Variants

```php
$variantNames = $app->listVariants($originalId);
```

The method returns the names of published variants in lexical order,
including variants whose generators are no longer configured.

It returns an empty list when the original is absent or pending
deletion, or when it has no published variants.

Use [configuration discovery](../application/configured-variants.md)
to see which generators are configured. Use this list to see what is
already stored.

Listing does not load image contents, execute variant generators,
or publish lifecycle events.

An adapter without listing support throws `UnsupportedOperationException`.

A failure while listing is reported as `VariantReadException`.

## Regenerate a Variant

```php
$thumbnail = $app->regenerateVariant(
    $originalId,
    'thumbnail',
);
```

Generates a fresh variant using the configured generator
and replaces the stored version if one exists.

Use this method after changing a variant configuration
when existing variants need to be updated.

A `VariantGeneratedEvent` is published after successful
generation and persistence.

Initial generation and regeneration publish the same
lifecycle event type.

No separate regeneration event is provided.

If generation or storage fails, no lifecycle event
is published for that operation.

## Delete a Variant

```php
$deleted = $app->deleteVariant(
    $originalId,
    'thumbnail',
);
```

Removes a stored variant associated with an original image.

The method returns:

- `true` when deletion has been completed.
- `false` when the variant does not exist and no incomplete
  deletion remains.

The original image and all other associated variants
remain unchanged.

To delete the original and all variants stored for its ID, use
[`deleteOriginal()`](../originals/managing-originals.md#delete-an-original).

### Lifecycle Event Behavior

A `VariantDeletedEvent` is published after the storage adapter
reports successful individual variant deletion.

No lifecycle event is published when the storage operation
returns `false` or throws an exception.

The event provides the original ID and the deleted variant name.

### Cascade Deletion

Deleting an original removes all variants associated with
its ID.

A successful cascade deletion publishes a single
`OriginalDeletedEvent`.

Individual `VariantDeletedEvent` instances are not published
for variants removed during cascade deletion.

Consumers maintaining external indexes, caches, or references
should account for both individual variant deletion and
original cascade deletion.

### Configuration Independence

Deleting a variant does not require a configured generator.

This allows applications to remove previously generated
variants that are no longer part of the current configuration.

The registered generators remain unchanged, and no generator
is executed during deletion.

### Generate a Deleted Variant Again

A deleted variant can be generated again if its generator
is still configured and the original image remains available.

```php
$app->deleteVariant($originalId, 'thumbnail');

$thumbnail = $app->getOrGenerateVariant(
    $originalId,
    'thumbnail',
);
```

If both operations successfully modify storage, they publish
their corresponding lifecycle events:

1. `VariantDeletedEvent`
2. `VariantGeneratedEvent`

These are separate operations. They are not executed as
a single transaction.

If deletion or its event dispatch throws an exception,
the subsequent generation call is not reached in this example.

### Error Handling

Variant deletion may throw:

- `UnsupportedOperationException` when the storage adapter
  does not support variant deletion.
- `VariantDeletionException` when deletion cannot be completed.

```php
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;

try {
    $deleted = $app->deleteVariant(
        $originalId,
        'thumbnail',
    );
} catch (UnsupportedOperationException $exception) {
    // Handle an unsupported storage operation.
} catch (VariantDeletionException $exception) {
    // Handle an incomplete or failed deletion.
}
```

The storage adapter is responsible for implementing deletion
and handling incomplete deletion operations.

When lifecycle event listeners are configured, exceptions
thrown during event dispatch may also propagate to the caller.

The preceding example handles specific exception types but
does not handle every possible listener failure.

Listeners may themselves throw these exception types.
The exception type alone does not necessarily identify
whether a failure occurred during storage or event dispatch.

For storage-specific behavior, see:

- [Local storage](../storage/local-storage.md)
- [Custom storage](../storage/custom-storage.md)

## Discover Configured Variants

```php
$names = $app->getConfiguredVariantNames();
```

This method returns configured variant names, not a list
of variants stored for a specific original image.

Configuration discovery does not access storage, execute
variant generators, or publish lifecycle events.

## Lifecycle Event Integration

ImageDock provides two lifecycle events for variant operations:

| Event                   | Published after                                                |
|-------------------------|----------------------------------------------------------------|
| `VariantGeneratedEvent` | Successful variant generation or regeneration and persistence. |
| `VariantDeletedEvent`   | Successful individual variant deletion.                        |

### Variant Generated Event

The `VariantGeneratedEvent` provides:

| Property      | Type          | Description                            |
|---------------|---------------|----------------------------------------|
| `originalId`  | `string`      | Identifier of the associated original. |
| `variantName` | `string`      | Name of the generated variant.         |
| `image`       | `StoredImage` | Generated and persisted image.         |

The image property provides access to the encoded image bytes
and media type without requiring an additional storage read.

### Variant Deleted Event

The `VariantDeletedEvent` provides:

| Property      | Type     | Description                            |
|---------------|----------|----------------------------------------|
| `originalId`  | `string` | Identifier of the associated original. |
| `variantName` | `string` | Name of the deleted variant.           |

The event does not contain the deleted image contents.

### Registering Variant Event Listeners

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Variant\VariantGeneratedEvent;
use ImageDock\Core\Event\Variant\VariantDeletedEvent;

$provider = new ListenerProvider();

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

$dispatcher = new EventDispatcher($provider);
```

Supply the dispatcher when initializing the application.

```php
$app = ImageDockApplication::fromConfig(
    config: $config,
    variantDefinitions: $variantDefinitions,
    eventDispatcher: $dispatcher,
);
```

The dispatcher can also be supplied through `withStorage()`
when using a custom storage adapter and registered variant
generators.

### Listener Exceptions

Lifecycle events are dispatched synchronously after the
corresponding storage operation reports successful completion.

Exceptions thrown during event dispatch are propagated
to the application caller.

A listener failure does not automatically roll back
a completed storage operation.

If a `VariantGeneratedEvent` listener throws an exception,
the generated variant has already been persisted, but the
operation may not return its `StoredImage` result.

If a `VariantDeletedEvent` listener throws an exception,
the completed deletion is not automatically reversed.

Consumers should account for these behaviors when implementing
error handling, retry mechanisms, and external synchronization.

### Extension Responsibilities

Custom variant generators are responsible for producing
the transformed image.

Storage adapters are responsible for persisting, retrieving,
and deleting image contents.

ImageDock coordinates lifecycle event publication at the
operation level.

Custom generators and storage adapters do not need to
publish ImageDock lifecycle events themselves.

See [Lifecycle events](../events/lifecycle-events.md)
for additional publication guarantees and limitations.

## Related Documentation

- [Application configuration](../application/configuration.md)
- [Discovering configured variants](../application/configured-variants.md)
- [Managing originals](../originals/managing-originals.md)
- [Fit modes](fit-modes.md)
- [Output formats](output-formats.md)
- [GD engine](../engines/gd-engine.md)
- [Custom image engines](../engines/custom-engines.md)
- [Event system overview](../events/overview.md)
- [Lifecycle events](../events/lifecycle-events.md)

---

[Back to documentation](../README.md)
