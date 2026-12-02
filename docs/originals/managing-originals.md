# Managing Originals

ImageDock Core provides methods for storing, retrieving, and deleting
original images through `ImageDockApplication`.

Successful original storage and deletion operations publish
lifecycle events through the configured event dispatcher.

## Store an Original From a File

```php
$originalId = $app->storeOriginalFromFile(
    __DIR__ . '/photo.png',
);
```

The method reads the supplied local file and returns the generated
original ID. Symfony Mime checks the file contents, and ImageDock
validates the image header. When the MIME guess is unavailable or
generic, the image header determines the media type. If the two
detectors identify different formats, the import fails before storage.
Local storage uses its configured media types and extensions.

Header validation inspects the image metadata. A complete decode
happens later when an image engine processes the original.

An `OriginalStoredEvent` is published after successful persistence.

File and memory imports share the same storage and event publication logic.

No lifecycle event is published if reading, image validation,
or storage fails.

## Store an Original From Memory

```php
$originalId = $app->storeOriginal($bytes);
```

Use this method when the image bytes are already available
in memory.

An `OriginalStoredEvent` is published after the storage adapter
reports successful persistence.

The event provides the generated original ID and the
stored `StoredImage` instance.

No lifecycle event is published if image validation or
storage fails.

## Retrieve an Original

```php
$original = $app->getOriginal($originalId);
```

The method returns a `StoredImage` instance or `null`
when the original ID is unknown.

Retrieving an original does not publish a lifecycle event.

## List Stored Originals

```php
$originalIds = $app->listOriginals();
```

The method returns published original IDs in lexical order. IDs such
as `'10'` and `'2'` remain strings and sort in that order.

The list is empty when no originals are published.

Listing does not load image contents or publish lifecycle events.

An adapter without listing support throws `UnsupportedOperationException`.

A failure while listing is reported as `OriginalReadException`.

## Delete an Original

```php
$deleted = $app->deleteOriginal($originalId);
```

This operation removes the original and all variants stored for its ID,
including variants without a configured generator.

Other originals and their variants remain available.

- `true` means deletion completed, including when a retry completed
  a pending deletion.
- `false` means the original is absent and no deletion is pending.

`OriginalDeletionException` reports a failed or incomplete deletion.

`UnsupportedOperationException` means the storage adapter does not
support original deletion.

### Deletion Events

An `OriginalDeletedEvent` is published after the storage adapter
reports successful deletion.

No lifecycle event is published when the storage operation
returns `false` or throws an exception.

### Cascade Deletion

Original deletion includes all associated stored variants,
regardless of the current generator configuration.

A successful cascade deletion publishes a single
`OriginalDeletedEvent`.

Individual `VariantDeletedEvent` instances are not published
for variants removed during cascade deletion.

Consumers maintaining external indexes, caches, or image references
should handle `OriginalDeletedEvent` as the deletion of both the
original and all its associated variants.

## Stored Image

A `StoredImage` provides:

- `bytes`: the encoded image content.
- `mediaType`: the image media type.

Keep the generated original ID to retrieve the image
or generate variants later.

The same image content is available through the `image`
property of `OriginalStoredEvent`.

Listeners do not need to retrieve the stored original again
to access its encoded bytes or media type.

## Lifecycle Event Integration

ImageDock provides two lifecycle events for original operations:

| Event                  | Published after                                      |
|------------------------|------------------------------------------------------|
| `OriginalStoredEvent`  | Successful original storage.                         |
| `OriginalDeletedEvent` | Successful original and associated variant deletion. |

### Registering Original Event Listeners

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Original\OriginalStoredEvent;
use ImageDock\Core\Event\Original\OriginalDeletedEvent;

$provider = new ListenerProvider();

$provider->addListener(
    OriginalStoredEvent::class,
    static function (OriginalStoredEvent $event): void {
        printf(
            "Original stored: %s (%s)\n",
            $event->originalId,
            $event->image->mediaType,
        );
    },
);

$provider->addListener(
    OriginalDeletedEvent::class,
    static function (OriginalDeletedEvent $event): void {
        printf(
            "Original deleted: %s\n",
            $event->originalId,
        );
    },
);

$dispatcher = new EventDispatcher($provider);
```

Supply the dispatcher when initializing the application:

```php
$app = ImageDockApplication::fromConfig(
    config: $config,
    eventDispatcher: $dispatcher,
);
```

The dispatcher can also be supplied through `withStorage()`
when using a custom storage adapter.

### Listener Exceptions

Lifecycle events are dispatched synchronously after the
corresponding storage operation reports successful completion.

Exceptions thrown during event dispatch are propagated
to the application caller.

A listener failure does not automatically roll back
a completed storage operation.

If an `OriginalStoredEvent` listener throws an exception,
the original has already been stored, but its generated ID
may not be returned to the caller.

If an `OriginalDeletedEvent` listener throws an exception,
the completed deletion is not automatically reversed.

Consumers should consider these behaviors when implementing
error handling, retries, and external synchronization.

See [Lifecycle events](../events/lifecycle-events.md)
for additional publication guarantees and limitations.

## Engine Requirements

Original storage, retrieval, listing, and deletion can run
without an image engine.

Lifecycle event publication does not require an image engine.

## Related Documentation

- [Application API](../application/README.md)
- [Application configuration](../application/configuration.md)
- [Local storage](../storage/local-storage.md)
- [Custom storage adapters](../storage/custom-storage.md)
- [Managing variants](../variants/managing-variants.md)
- [Event system overview](../events/overview.md)
- [Lifecycle events](../events/lifecycle-events.md)

---

[Back to documentation](../README.md)
