# Local Storage Architecture

## Overview

`LocalStorage` is the filesystem-based implementation of
`StorageInterface`.

It acts as a public facade that assembles internal components,
coordinates storage configuration, and delegates image storage
operations.

The internal architecture separates filesystem access, path resolution,
media type resolution, locking, and image lifecycle management.

## Component Architecture

```mermaid
flowchart TD
    SI[StorageInterface] -.-> LS[LocalStorage]
    LS --> OS[LocalOriginalStorage]
    LS --> VS[LocalVariantStorage]
    LS --> MR[MediaTypeRegistry]
    OS --> SP[StoragePaths]
    OS --> FI[FilesystemInterface]
    OS --> SL[StorageLock]
    OS --> MR
    VS --> OS
    VS --> SP
    VS --> FI
    VS --> SL
    VS --> MR
    SL --> SLS[StorageLockStore]
    FI -.-> FS[Filesystem]
```

## Component Responsibilities

| Component              | Responsibility                                                              |
|------------------------|-----------------------------------------------------------------------------|
| `LocalStorage`         | Public storage facade and component composition.                            |
| `LocalOriginalStorage` | Original image storage, retrieval, and recoverable deletion.                |
| `LocalVariantStorage`  | Variant lifecycle, deletion recovery, and cleanup during original deletion. |
| `StoragePaths`         | Storage path resolution and path segment validation.                        |
| `FilesystemInterface`  | Internal contract for filesystem operations.                                |
| `Filesystem`           | Concrete implementation of filesystem operations.                           |
| `StorageLock`          | Acquires and releases a Symfony lock around each synchronized operation.   |
| `StorageLockStore`     | Implements Symfony Lock on the existing file using PHP’s `flock()`.        |
| `MediaTypeRegistry`    | Media type mapping validation and bidirectional extension resolution.       |

## Component Composition

`LocalStorage` creates and shares the following internal dependencies:

- `StoragePaths`
- `Filesystem`
- `StorageLock`
- `MediaTypeRegistry`

Both original and variant storage components receive the same
instances of these dependencies. `LocalVariantStorage` also uses
`LocalOriginalStorage` to check original availability before publication.

Filesystem operations are accessed through `FilesystemInterface`.

This internal interface allows filesystem failures to be simulated
in tests without relying exclusively on operating system permissions
or platform-specific filesystem behavior.

These components are internal implementation details and are not
intended to be used as public extension points.

Applications requiring a different storage implementation should
implement `StorageInterface`.

## Storage Layout

With the default naming strategy and directory configuration,
a storage root may contain the following structure:

```text
storage/
├── .imagedock.lock
├── originals/
│   └── abc123.png
└── variants/
    └── abc123/
        ├── thumbnail.current
        └── thumbnail-0123456789abcdef0123456789abcdef.webp
```

Directory names, file names, supported media types, and file
extensions depend on the storage configuration.

### Original Images

Original images are stored under unique identifiers.

An existing original cannot be overwritten through the original
storage operation, including when a different supported media type
is supplied.

Original retrieval searches the configured file extensions. A pending
deletion marker reserves the original identifier across those extensions.

### Named Variants

Named variants use versioned image files.

A `.current` reference contains the version identifier and file
extension of the currently published image.

For example:

```text
0123456789abcdef0123456789abcdef.webp
```

The reference identifies the corresponding versioned image file:

```text
thumbnail-0123456789abcdef0123456789abcdef.webp
```

This approach allows a new variant version to be written before
replacing the current reference.

### Variant Deletion Markers

A `.deleting` file represents a pending variant deletion.

It contains the same version identifier and extension as the
original `.current` reference.

During deletion, the current reference is moved to the
deletion marker before the referenced image is removed.

An interrupted deletion may leave the following structure:

```text
storage/
└── variants/
    └── abc123/
        ├── thumbnail.deleting
        └── thumbnail-0123456789abcdef0123456789abcdef.webp
```

The versioned image may already have been removed when
the deletion marker remains.

Deletion markers are internal storage metadata and must not
be modified manually during storage operations.

## Stored Image Listing

With the default file namer, original IDs are the base names of
published original files. Local original storage enumerates files with
configured image extensions. Original deletion markers are excluded.

Local variant storage checks original availability and reads `.current`
references under the same shared lock. It checks for conflicting
deletion markers, validates the referenced version and checks that its
image file exists. The variant directory is scanned only for the
requested original, and only the published variant names are returned.

Each operation sorts names or identifiers lexically and leaves image
contents on disk. Custom naming strategies are unsupported for local
listing because the existing naming contract only maps IDs and variant
names to filenames.

## Variant Publication

```mermaid
sequenceDiagram
    participant LS as LocalStorage
    participant VS as LocalVariantStorage
    participant SL as StorageLock
    participant OS as LocalOriginalStorage
    participant FS as FilesystemInterface
    LS ->> VS: Store variant
    VS ->> SL: Acquire exclusive lock
    VS ->> OS: Check original availability

    alt Original absent or pending deletion
        VS ->> VS: Reject publication
    else Original available
        VS ->> FS: Ensure destination directory
        VS ->> FS: Read previous reference
        VS ->> VS: Check and recover variant deletion state

        alt Conflicting references or recovery fails
            VS ->> VS: Reject publication
        else Variant can be published
            VS ->> FS: Write new versioned image
            VS ->> FS: Publish current reference
            VS ->> FS: Attempt obsolete version cleanup
        end
    end

    VS ->> SL: Release lock
    VS -->> LS: Return or throw
```

Before creating the destination directory, local variant storage checks
that the original exists and has no pending deletion. The check and
publication execute under the same exclusive lock. An unavailable
original causes `VariantWriteException`.

Local variant storage also checks for a pending deletion of the same
variant before publishing a new version.

A pending deletion must be completed before publication
can proceed.

If recovery fails, the new version is not published.

The previous published version remains current until the new
reference has been successfully published.

If reference publication fails, removal of the unpublished
image file is attempted.

Cleanup of obsolete versions is best-effort.

## Original Deletion

`LocalStorage::deleteOriginal()` delegates to `LocalOriginalStorage` and
passes `LocalVariantStorage::deleteAll()` for variant cleanup. The
original storage component acquires one exclusive lock for the cascade.

1. Find the original file and any deletion marker across the configured
   extensions. The operation returns `false` if both are absent.
   A published file alongside a marker, multiple markers, or an invalid
   marker causes the operation to fail.
2. Move the original file to a sibling path with a `.deleting` suffix,
   such as `originals/abc123.png.deleting`. If a marker already exists,
   resume from that marker.
3. Clean up the variant directory for the original ID. The directory is
   keyed by ID even when a custom naming strategy changes the filenames.
   Cleanup removes recognized references, variant deletion markers,
   versioned images, and temporary files, then removes the directory.
   Unexpected entries and symbolic links cause the operation to fail.
4. Remove the original deletion marker and return `true`.

If cleanup fails, the marker remains and the adapter reports an
`OriginalDeletionException` with the original ID and underlying cause.
Retry deletion for the same ID after resolving the cause. Files already
removed stay removed. Remaining variants with valid references can
still be read until their cleanup completes.

## Variant Deletion

Variant deletion is handled by `LocalVariantStorage`.

The operation does not require a configured variant generator
and does not modify the original image or other variants.

Deletion is performed under an exclusive storage lock.

### Deletion Sequence

```mermaid
sequenceDiagram
    participant LS as LocalStorage
    participant VS as LocalVariantStorage
    participant SL as StorageLock
    participant FS as FilesystemInterface
    LS ->> VS: delete()
    VS ->> SL: Acquire exclusive lock
    VS ->> FS: Read current reference
    VS ->> VS: Validate deletion state
    VS ->> FS: Move current reference to deletion marker

    alt Image deletion succeeds
        VS ->> FS: Remove versioned image
        VS ->> FS: Remove deletion marker
        VS ->> VS: Return true
    else Image deletion fails
        VS ->> FS: Attempt reference restoration
        VS ->> VS: Report deletion failure
    end

    VS ->> SL: Release lock
    VS -->> LS: Return or throw
```

For a currently published variant, the deletion process:

1. Reads the current reference.
2. Checks for a conflicting deletion marker.
3. Verifies that the referenced image exists.
4. Moves the `.current` reference to `.deleting`.
5. Removes the referenced image file.
6. Removes the deletion marker.

The operation returns `true` only when deletion has been
completed.

If neither a current reference nor a pending deletion exists,
the operation returns `false`.

## Variant Deletion States

```mermaid
stateDiagram-v2
    [*] --> Published: Variant stored
    Published --> PendingDeletion: Move current reference
    PendingDeletion --> PendingCleanup: Remove image
    PendingDeletion --> Published: Restore reference
    PendingDeletion --> PendingDeletion: Restoration fails
    PendingCleanup --> Absent: Remove deletion marker
    PendingCleanup --> PendingCleanup: Marker cleanup fails
    Absent --> Published: Store new version
```

| State            | `.current` | `.deleting` | Referenced image |
|------------------|------------|-------------|------------------|
| Published        | Present    | Absent      | Present          |
| Pending deletion | Absent     | Present     | Present          |
| Pending cleanup  | Absent     | Present     | Absent           |
| Absent           | Absent     | Absent      | Absent           |

These states describe the normal deletion and recovery lifecycle.

Unexpected or conflicting filesystem states may require
additional investigation.

## Reference Restoration

If removal of the versioned image fails after the current
reference has been moved, local variant storage attempts
to restore the original reference.

```text
thumbnail.deleting
        |
        | Restore reference
        v
thumbnail.current
```

If restoration succeeds, the variant remains published.

The original deletion failure is still reported to the caller.

If restoration also fails, both failures are preserved through
`VariantRestorationException`.

This internal exception retains:

- The original image deletion failure.
- The reference restoration failure.

The public storage operation reports a `VariantDeletionException`
containing the internal failure information.

The deletion marker remains available for a subsequent
recovery attempt when restoration cannot be completed.

## Variant Deletion Recovery

Pending deletions can be recovered through subsequent
operations targeting the same variant.

Recovery occurs when:

- Deleting a variant again.
- Storing a new version of a variant.

Recovery is performed under an exclusive storage lock.

### Recovery Sequence

```mermaid
flowchart TD
    A[Resume pending deletion] --> B{Deletion marker exists?}
    B -->|No| C[No pending deletion]
    B -->|Yes| D[Read deletion marker]
    D --> E{Reference valid?}
    E -->|No| F[Report failure]
    E -->|Yes| G{Referenced image exists?}
    G -->|Yes| H[Remove referenced image]
    G -->|No| I[Remove deletion marker]
    H -->|Success| I
    H -->|Failure| F
    I -->|Success| J[Deletion completed]
    I -->|Failure| F
```

If the referenced image still exists, recovery attempts
to remove it.

If the image has already been removed, recovery proceeds
directly to deletion marker cleanup.

A recovery failure prevents the operation from reporting
successful deletion or publishing a new variant version.

## Conflicting References

A variant may encounter an unexpected state where both
a `.current` reference and a `.deleting` marker exist.

```text
variants/
└── abc123/
    ├── thumbnail.current
    ├── thumbnail.deleting
    ├── thumbnail-0123456789abcdef0123456789abcdef.webp
    └── thumbnail-fedcba9876543210fedcba9876543210.webp
```

Local variant storage rejects deletion and publication
when conflicting references are detected.

The implementation does not automatically decide which
reference should take precedence.

This avoids overwriting an existing deletion marker or
removing a potentially valid published image.

Automatic reconciliation of conflicting references is
not currently implemented.

## Media Type Resolution

`MediaTypeRegistry` centralizes the configured mapping between
media types and file extensions.

The default mapping is:

| Media type   | Extension |
|--------------|-----------|
| `image/png`  | `png`     |
| `image/jpeg` | `jpeg`    |
| `image/webp` | `webp`    |

Each configured extension must:

- Contain only lowercase letters and digits.
- Be unique within the mapping.
- Not contain a leading dot.

Media type support does not imply validation of image contents.

## Concurrency

The storage lock is located at:

```text
.imagedock.lock
```

The lock coordinates cooperating storage operations within
the same storage root.

| Operation                        | Lock mode                                |
|----------------------------------|------------------------------------------|
| Store original                   | Exclusive                                |
| Find original                    | None                                     |
| List original IDs                | Shared                                   |
| Delete original and its variants | Exclusive                                |
| Store variant                    | Exclusive                                |
| Find variant                     | Shared                                   |
| List variant names               | Shared                                   |
| Delete variant                   | Exclusive                                |
| Resume variant deletion          | Exclusive, held by the calling operation |

Deletion recovery executes within the exclusive lock already
held by the calling storage operation.

It does not acquire an additional storage lock.

`StorageLock` uses Symfony Lock with `StorageLockStore`, which acquires
PHP `flock()` locks on this path. It uses blocking acquisition for storage
operations and releases the lock after each operation. Coordination
depends on the underlying filesystem.

The internal lock file must not be removed or replaced while
storage instances are operating.

Image generation is performed outside the storage lock.

Concurrent requests may therefore generate the same missing variant
more than once. If a generation finishes after its original is deleted,
publication fails while the original is absent. If a caller manually
reuses the ID after deletion completes, the availability check cannot
distinguish the replacement from the original used for generation.

## Error Handling

Internal components report filesystem and configuration failures
through exceptions.

Variant storage operations translate runtime failures into
operation-specific exceptions:

- `VariantWriteException`
- `VariantReadException`
- `VariantDeletionException`

The internal `VariantRestorationException` preserves both
deletion and restoration failures when reference restoration
cannot be completed.

A missing image is distinct from a detected reading failure.

An unsupported media type is reported through
`UnsupportedMediaTypeException`.

`LocalStorage::deleteOriginal()` reports operational failures through
`OriginalDeletionException`. Original storage reads and writes retain
their existing exception behavior.

## Testing Strategy

Local storage behavior is verified through filesystem-based
integration tests and targeted failure simulation.

The test suite covers scenarios including:

- Original image storage and retrieval.
- Cascading original deletion and recovery after a cleanup failure.
- Rejection of late variant publication after original deletion.
- Rejection of original ID reuse while deletion is pending.
- Variant publication and replacement.
- Variant deletion.
- Preservation of unrelated images.
- Deletion marker creation failures.
- Image deletion failures.
- Reference restoration failures.
- Deletion marker cleanup failures.
- Recovery of interrupted deletions.
- Recovery before variant publication.
- Invalid deletion references.
- Conflicting references.

`FilesystemInterface` allows internal filesystem operations
to be replaced with controlled test doubles.

This makes it possible to simulate failures at specific stages
of the deletion lifecycle.

Filesystem-based tests complement these simulations by verifying
actual file and directory behavior.

## Current Limitations

The local storage implementation is still evolving.

The following limitations are known:

- Original reads are not currently protected by the storage lock.
- Original deletion recovery requires a subsequent delete call for
  the same original ID. Individual variant deletion can also be
  recovered during publication for that variant.
- Conflicting references are not automatically reconciled.
- Unexpected process termination may leave orphaned files.
- Cleanup of obsolete variant versions is best-effort.
- Automatic storage-wide recovery and orphan cleanup are not
  currently implemented.
- Concurrent variant generation is not deduplicated.
- Storage initialization is not fully synchronized.
- Full transactional filesystem guarantees are not provided.
- Cross-platform concurrency and filesystem failure scenarios
  require additional integration testing.

Persistent deletion markers improve recoverability but do not
guarantee recovery from every possible filesystem failure.

These limitations must be considered when evaluating storage
reliability in production environments.

## Design Principles

The local storage architecture follows these principles:

- Keep the public storage API independent of filesystem details.
- Assign focused responsibilities to internal components.
- Share dependencies instead of duplicating configuration.
- Preserve existing images when publication fails.
- Distinguish missing resources from detected operational failures.
- Preserve failure information when recovery also fails.
- Recover pending deletions before publishing new variant versions.
- Reject conflicting states instead of silently overwriting them.
- Introduce abstractions only when justified by concrete requirements.

## Related Documentation

- [Core Architecture](core.md)
- [Local Storage Configuration](../storage/local-storage.md)
- [Custom Storage Adapters](../storage/custom-storage.md)
- [File Naming](../storage/file-naming.md)
- [Managing Variants](../variants/managing-variants.md)

---

[Back to documentation](../README.md)
