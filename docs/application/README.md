# ImageDock Application

`ImageDockApplication` is the supported public application entry point
of ImageDock Core.

It provides a high-level API for storing originals, managing named
variants, configuring storage adapters and variant generators, and
integrating lifecycle events into external applications.

## Application Creation

| Method          | Description                                          |
|-----------------|------------------------------------------------------|
| `withStorage()` | Create an application with a custom storage adapter. |
| `fromConfig()`  | Create an application with local storage.            |

The application constructor is private.

External consumers must initialize the application through
one of the supported factory methods.

Both factory methods accept an optional PSR-14 event dispatcher
for lifecycle event publication.

`ImageDockCore` is an internal implementation detail and
must not be directly instantiated by external consumers.

See the [Application Migration Guide](migration.md) for
instructions on migrating previous integrations.

## Original Operations

| Method                    | Description                                     |
|---------------------------|-------------------------------------------------|
| `getOriginal()`           | Retrieve a stored original.                     |
| `listOriginals()`         | List published original IDs.                    |
| `storeOriginal()`         | Store original image bytes.                     |
| `storeOriginalFromFile()` | Store an original from a local file.            |
| `deleteOriginal()`        | Delete an original and all its stored variants. |

Successful original storage and deletion operations publish
their corresponding lifecycle events.

Original retrieval and listing do not publish lifecycle events.

## Variant Operations

| Method                   | Description                              |
|--------------------------|------------------------------------------|
| `getVariant()`           | Retrieve a stored variant.               |
| `listVariants()`         | List published variants for an original. |
| `getOrGenerateVariant()` | Retrieve or generate a named variant.    |
| `regenerateVariant()`    | Generate and replace a stored variant.   |
| `deleteVariant()`        | Delete a stored variant.                 |

Direct variant retrieval, listing, and deletion do not require
a configured generator.

Both `getOrGenerateVariant()` and `regenerateVariant()` require
a generator registered for the requested variant name.

This requirement applies to `getOrGenerateVariant()` even when
the requested variant is already stored.

Use `getVariant()` to retrieve a stored variant independently
of the current generator configuration.

Deleting a variant preserves the original image, all other
associated variants, and the registered generator configuration.

Successful variant generation, regeneration, and individual
deletion operations publish their corresponding lifecycle events.

Returning an existing variant without generation does not
publish a lifecycle event.

## Configuration Discovery

| Method                        | Description                        |
|-------------------------------|------------------------------------|
| `getConfiguredVariantNames()` | Discover configured variant names. |

Configuration discovery does not access storage, execute
variant generators, or publish lifecycle events.

## Event System Integration

ImageDock supports lifecycle event publication through the
PSR-14 event dispatcher standard.

Consumers can supply an implementation of
`Psr\EventDispatcher\EventDispatcherInterface` through the optional
`eventDispatcher` parameter of either application factory method.

When no dispatcher is supplied, ImageDock creates its own
dispatcher with an empty listener provider.

### Lifecycle Events

| Event                   | Published after                                            |
|-------------------------|------------------------------------------------------------|
| `OriginalStoredEvent`   | Successful original storage.                               |
| `OriginalDeletedEvent`  | Successful original and associated variant deletion.       |
| `VariantGeneratedEvent` | Successful variant generation or regeneration and storage. |
| `VariantDeletedEvent`   | Successful individual variant deletion.                    |

Lifecycle events are dispatched synchronously after the
corresponding storage operation reports successful completion.

Deleting an original and its associated variants publishes
a single `OriginalDeletedEvent`.

Individual `VariantDeletedEvent` instances are not published
during cascade deletion.

### Exception Behavior

Exceptions thrown during event dispatch are propagated
to the application caller.

A listener failure does not automatically roll back
a completed storage operation.

Consumers should account for this behavior when implementing
error handling, retries, and external synchronization.

### Further Reading

- [Event system overview](../events/overview.md)
- [Lifecycle events](../events/lifecycle-events.md)
- [Event dispatcher](../events/dispatcher.md)
- [Event listeners](../events/listeners.md)
- [Event subscribers](../events/subscribers.md)

## Architecture

The application API provides the supported integration
boundary between external consumers and the internal Core.

- [Core architecture](../architecture/core.md)
- [Architecture classification](../architecture/classification.md)
- [Architecture validation](../architecture/validation.md)

Architectural decisions are documented in Architecture
Decision Records (ADRs).

- [ADR-001 — ImageDock architecture](../architecture/decisions/ADR-001-image-dock-architecture.md)

Each ADR describes its context, decisions, consequences,
and status.

## Guides

- [Application configuration](configuration.md)
- [Discovering configured variants](configured-variants.md)
- [Application migration guide](migration.md)
- [Managing originals](../originals/managing-originals.md)
- [Managing variants](../variants/managing-variants.md)
- [Lifecycle events](../events/lifecycle-events.md)

---

[Back to documentation](../README.md)
