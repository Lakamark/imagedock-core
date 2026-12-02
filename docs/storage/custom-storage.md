# Custom Storage Adapters

ImageDock Core supports developer-provided storage adapters
through `StorageInterface`.

## Register an Adapter

```php
$app = ImageDockApplication::withStorage($storage);
```

The supplied adapter must implement:

`ImageDock\Core\Contracts\Storage\StorageInterface`

## Responsibilities

A storage adapter is responsible for:

- Reporting supported media types.
- Storing original images.
- Retrieving original images.
- Storing and replacing named variants.
- Retrieving named variants.
- Deleting originals and all their stored variants.
- Deleting named variants.
- Preserving existing images when a write fails.
- Preventing partial images from becoming visible.
- Handling incomplete original and variant deletion operations.
- Reporting unsupported operations explicitly.

Refer to `StorageInterface` for the current method contracts
and exception requirements.

## Stored Image Listing

Adapters that support discovery can implement
`ImageDock\Core\Contracts\Storage\StorageListingInterface` alongside
`StorageInterface`.

- `listOriginals()` returns a list of published original IDs.
- `listVariants(string $originalId)` returns a list of published names
  for that original, including variants without a configured generator.
  Return an empty list if the original is absent or pending deletion.

Return both lists in lexical order, keeping numeric IDs and names as
strings. Exclude pending deletions and avoid loading image contents.

Report a listing failure as `OriginalReadException` or
`VariantReadException`, according to the operation. An invalid variant
listing ID may raise `InvalidArgumentException`.

Existing adapters can continue to implement `StorageInterface` alone.
The application reports an unsupported listing operation with
`UnsupportedOperationException`. An adapter may also throw this
exception when its configuration prevents listing.

## Original Deletion

**Breaking change for custom adapters.** Every `StorageInterface`
implementation must declare the following method:

```php
public function deleteOriginal(string $id): bool;
```

An adapter that supports the operation deletes the original and all
its stored variants, including variants without a configured generator.
It preserves other originals and their variants.

Return `true` when deletion completes, including after a retry.
Return `false` when the original is absent and no deletion is pending.
If the operation cannot complete, throw `OriginalDeletionException`.
An adapter without support for original deletion must throw
`UnsupportedOperationException`.

The adapter is responsible for coordinating publication and deletion
and for recovering from an incomplete deletion using its storage backend.

## Variant Deletion

Custom storage adapters must implement the following method:

```php
public function deleteVariant(
    string $originalId,
    string $variantName,
): bool;
```

The implementation must:

- Delete only the requested variant.
- Preserve the associated original image.
- Preserve all other variants.
- Return `true` when deletion has been completed.
- Return `false` when the variant does not exist and no
  incomplete deletion remains.
- Report failures instead of silently ignoring them.

Variant deletion must remain independent of the application's
configured generators.

## Unsupported Operations

A custom storage adapter may explicitly reject an operation
that it does not support.

For example, an adapter that does not support variant deletion
can implement the method as follows:

```php
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;

public function deleteVariant(
    string $originalId,
    string $variantName,
): bool {
    throw new UnsupportedOperationException(
        'Variant deletion is not supported.',
    );
}
```

Returning `false` for an unsupported operation is incorrect.
The value `false` indicates that the requested variant is absent
and no incomplete deletion remains.

## Deletion Failures

When a supported variant deletion operation cannot be completed,
the adapter must throw:

`ImageDock\Core\Exception\Variant\VariantDeletionException`

An incomplete deletion must not be reported as successful.

If a previous deletion remains incomplete, the adapter must
complete the pending deletion or report the failure.

## Implementation Independence

ImageDock Core defines storage contracts without imposing
a specific storage architecture.

Custom adapters may use different storage backends, including:

- Local or remote filesystems.
- Relational databases.
- Object storage services.
- Distributed storage systems.
- In-memory storage.

Developers are responsible for selecting appropriate mechanisms
for consistency, concurrency, error handling, and recovery
according to their storage backend.

The internal mechanisms used by `LocalStorage`, including
filesystem locks and persistent deletion markers, are not
mandatory for custom adapters.

However, every adapter must respect the public contracts
defined by `StorageInterface`.

## Related Documentation

- [Local storage](local-storage.md)
- [File naming](file-naming.md)
- [Application configuration](../application/configuration.md)
- [Managing variants](../variants/managing-variants.md)

---

[Back to documentation](../README.md)
