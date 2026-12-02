# Local Storage

ImageDock Core includes a local filesystem storage adapter
for storing originals and named variants.

## Default Directory Layout

```text
storage/images/
├── .imagedock.lock
├── originals/
└── variants/
```

The storage directories and internal lock file are created
as needed by storage operations.

## Custom Directories

```php
$config = new ApplicationConfig(
    storageRoot: __DIR__ . '/storage/images',
    originalsDirectory: 'uploads',
    variantsDirectory: 'generated',
);
```

The storage directories are relative to the configured storage root.

Original and variant directories must have distinct names.

## File Naming

Local storage supports configurable file naming strategies.

See [File naming strategies](file-naming.md).

## Stored Image Listing

`listOriginals()` lists published original IDs. `listVariants($originalId)`
lists published variant names for an available original. Both return
strings in lexical order under a shared storage lock. The operations
leave image files and deletion markers untouched.

Local listing requires the default file naming strategy. A custom
strategy can map an ID or variant name to a filename without providing
a way to recover the original value. Local storage reports this
configuration with `UnsupportedOperationException`.

Original listing recognizes files with configured image extensions.
Variant listing uses current references and verifies that they point
to existing versions with supported extensions. Invalid current
references or missing referenced files raise `VariantReadException`.
Pending deletions and obsolete versions are excluded.

## Variant Storage

Local storage maintains a reference to the currently published
version of each named variant.

When a variant is replaced, the new image is written before
its reference is published.

This prevents partially written images from becoming visible
through normal storage operations.

## Original Deletion

Local storage moves the original to a persistent marker such as
`originals/abc123.png.deleting`. It removes the files owned by that ID
from `variants/abc123/`, then removes the marker. The cascade covers
published variants, pending variant deletions, and known obsolete
versions in that directory.

If cleanup fails after the marker is created, the marker remains and
`OriginalDeletionException` preserves the original ID and underlying
cause. After resolving the cause, call `deleteOriginal()` again to
resume. Some files may already have been removed, and surviving
variants with intact references may still be readable.

The marker reserves the original ID while deletion is pending.

## Variant Deletion

A stored variant can be deleted through the application API:

```php
$deleted = $app->deleteVariant(
    $originalId,
    'thumbnail',
);
```

Local storage supports variant deletion independently of
the application's configured generators.

Deleting a variant preserves its associated original image
and all other variants.

The operation returns:

- `true` when deletion has been completed.
- `false` when the variant is absent and no incomplete
  deletion remains.

## Deletion Recovery

Local storage uses persistent deletion markers to track
incomplete variant deletion operations.

If a deletion fails, the adapter attempts to restore the
previous variant reference when possible.

If restoration cannot be completed, the deletion marker
is preserved to allow a subsequent operation to recover
the pending deletion.

Recovery can occur when:

- Deleting the same variant again.
- Storing a new version of the same variant.

Pending deletion must be completed before a new version
can be published.

If recovery fails, the operation reports an exception
instead of silently ignoring the incomplete deletion.

## Concurrency

Local storage uses Symfony Lock with an internal store backed by
PHP's `flock()` on `.imagedock.lock`. This lets existing and current
ImageDock processes coordinate on the same storage root.

Variant reads and listing operations use shared locks. Original
writes, variant writes, and both deletion operations use exclusive
locks. Reading a single original does not acquire this storage lock.

Variant publication checks that the original exists and has no
pending deletion under the same lock used to publish the variant.
A generation that finishes after deletion fails at publication while
its original is absent. If a caller manually reuses an ID after
deletion completes, the availability check cannot distinguish the
replacement from the original used for generation.

These locks coordinate cooperating storage instances
that use the same storage root.

Applications should not manually modify internal references,
deletion markers, or lock files while storage operations
are running.

## Limitations

Local storage does not provide full transactional filesystem
semantics.

Persistent deletion markers improve recovery from interrupted
deletion operations but do not guarantee recovery from every
possible filesystem failure.

Image generation itself is not synchronized by storage locks.
Concurrent requests may generate the same missing variant
more than once.

Filesystem behavior and locking guarantees may vary depending
on the operating system and storage environment.

## Related Documentation

- [File naming strategies](file-naming.md)
- [Custom storage adapters](custom-storage.md)
- [Managing originals](../originals/managing-originals.md)
- [Managing variants](../variants/managing-variants.md)
- [Local storage architecture](../architecture/local-storage.md)

---

[Back to documentation](../README.md)
