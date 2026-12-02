# Discovering Configured Variants

Use `ImageDockApplication::getConfiguredVariantNames()` to retrieve
the names of all configured variants.

## Usage

```php
$names = $app->getConfiguredVariantNames();
```

Example result:

```php
[
    'thumbnail',
    'preview',
    'banner',
]
```

## Behavior

- Returns a `list<string>`.
- Returns an empty list when no variants are configured.
- Preserves registration order.
- Includes definitions and custom generators.
- Returns each configured name only once.
- Converts numeric array keys to strings.
- Does not access storage.
- Does not execute variant generators.
- Does not publish lifecycle events.

When using `fromConfig()`, explicit generators take precedence
over definitions with the same name.

## Configured vs. Stored Variants

A configured variant is not necessarily generated or stored
for an original image.

Similarly, a stored variant may no longer have a configured
generator.

Use the appropriate application method depending on the
desired operation:

| Method | Purpose | Requires a configured generator |
| --- | --- | --- |
| `getConfiguredVariantNames()` | Discover configured variant names. | No |
| `listVariants()` | Discover stored variant names for an original. | No |
| `getVariant()` | Retrieve an existing stored variant. | No |
| `getOrGenerateVariant()` | Retrieve or generate a variant. | Yes |
| `regenerateVariant()` | Generate and store a fresh variant. | Yes |
| `deleteVariant()` | Delete a stored variant. | No |

The `getOrGenerateVariant()` method requires a configured
generator even when the requested variant is already stored.

## Lifecycle Events

Discovering configured or stored variant names does not
publish lifecycle events.

A `VariantGeneratedEvent` is published only after a variant
has been successfully generated and persisted.

Retrieving an existing variant without generation does not
publish a lifecycle event.

See [Lifecycle events](../events/lifecycle-events.md)
for additional information.

## Numeric Names

PHP may convert numeric string keys into integer array keys.

The discovery method converts these keys back to strings
to preserve its return contract.

Storage compatibility for numeric variant names depends on
the storage adapter's naming constraints.

## Related Documentation

- [Application configuration](configuration.md)
- [Managing variants](../variants/managing-variants.md)
- [Lifecycle events](../events/lifecycle-events.md)

---

[Back to Application API](README.md)
