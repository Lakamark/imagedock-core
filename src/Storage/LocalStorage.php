<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Contracts\Storage\Naming\FileNamerInterface;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Storage\StorageListingInterface;
use ImageDock\Core\DTO\Storage\Naming\DefaultFileNamer;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\OriginalAlreadyExistsException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Original\OriginalWriteException;
use ImageDock\Core\Exception\Storage\UnsupportedMediaTypeException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Core\Storage\Local\Filesystem\Filesystem;
use ImageDock\Core\Storage\Local\LocalOriginalStorage;
use ImageDock\Core\Storage\Local\LocalVariantStorage;
use ImageDock\Core\Storage\Local\MediaTypeRegistry;
use ImageDock\Core\Storage\Local\StorageLock;
use ImageDock\Core\Storage\Local\StoragePaths;
use InvalidArgumentException;
use RuntimeException;

/**
 * Provides filesystem-based storage for original images and named variants.
 *
 * Original images are stored under unique identifiers and cannot be
 * overwritten through the original storage operation.
 *
 * Named variants are stored as versioned files and may be replaced
 * or deleted independently of their associated original.
 *
 * Storage paths, file naming, supported media types, and file extensions
 * are configurable.
 *
 * When reopening an existing storage root, the same directory names,
 * file naming strategy, and media type mapping must be used to ensure
 * consistent access to previously stored images.
 *
 * Concurrent writes and variant reads and deletions are coordinated
 * through a shared storage lock.
 */
#[PublicApi]
final class LocalStorage implements StorageInterface, StorageListingInterface
{
    /**
     * Default supported media types and their file extensions.
     *
     * @var array<string, string>
     */
    private const array DEFAULT_EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpeg',
        'image/webp' => 'webp',
    ];

    private readonly LocalOriginalStorage $originals;

    private readonly LocalVariantStorage $variants;

    private readonly MediaTypeRegistry $mediaTypes;

    private readonly bool $usesDefaultFileNamer;

    /**
     * Create a local image storage adapter.
     *
     * The storage configuration is validated during construction.
     * Storage directories are created when required by write operations.
     *
     * @param string $root The root directory for stored images.
     * @param FileNamerInterface $fileNamer The image file naming strategy.
     * @param array<string, string> $extensionsByMediaType
     *     Supported media types mapped to unique lowercase alphanumeric
     *     file extensions without a leading dot.
     * @param string $originalsDirectory
     *     The directory name for original images, relative to the root.
     * @param string $variantsDirectory
     *     The directory name for named variants, relative to the root.
     *
     * @throws InvalidArgumentException If the storage configuration is invalid.
     */
    public function __construct(
        string $root,
        FileNamerInterface $fileNamer = new DefaultFileNamer(),
        array $extensionsByMediaType = self::DEFAULT_EXTENSIONS,
        string $originalsDirectory = 'originals',
        string $variantsDirectory = 'variants',
    ) {
        $this->usesDefaultFileNamer = $fileNamer::class === DefaultFileNamer::class;

        $paths = new StoragePaths(
            $root,
            $fileNamer,
            $originalsDirectory,
            $variantsDirectory,
        );

        $this->mediaTypes = new MediaTypeRegistry(
            $extensionsByMediaType,
        );

        $lock = new StorageLock($paths->lockPath());
        $filesystem = new Filesystem();

        $this->originals = new LocalOriginalStorage(
            $paths,
            $filesystem,
            $lock,
            $this->mediaTypes,
        );

        $this->variants = new LocalVariantStorage(
            $paths,
            $filesystem,
            $lock,
            $this->mediaTypes,
            $this->originals,
        );
    }

    /**
     * Determine whether a media type is supported for storage.
     *
     * Support is determined by the configured media type mapping.
     * This method does not inspect or validate image contents.
     *
     * @param string $mediaType The media type to check.
     *
     * @return bool True if supported, false otherwise.
     */
    public function supportsMediaType(string $mediaType): bool
    {
        return $this->mediaTypes->supports($mediaType);
    }

    /**
     * Store an original image under an unused identifier.
     *
     * An existing original cannot be overwritten, regardless of
     * its media type.
     *
     * @param string $id The original image identifier.
     * @param StoredImage $image The original image to store.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws UnsupportedMediaTypeException If the media type is unsupported.
     * @throws OriginalAlreadyExistsException If the identifier already exists
     *     or is reserved by a pending deletion.
     * @throws OriginalWriteException If the original cannot be stored.
     */
    public function storeOriginal(string $id, StoredImage $image): void
    {
        $extension = $this->mediaTypes->extensionFor($image->mediaType);

        try {
            $this->originals->store($id, $image, $extension);
        } catch (OriginalAlreadyExistsException $exception) {
            throw $exception;
        } catch (RuntimeException $exception) {
            throw new OriginalWriteException(
                "Could not store original '$id'.",
                previous: $exception,
            );
        }
    }

    /**
     * Find an original image by its ID.
     *
     * This operation retrieves an existing original without modifying
     * its contents or storage state.
     *
     * @param string $id The original image identifier.
     *
     * @return StoredImage|null The stored original, or null if absent.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws OriginalReadException If the original cannot be read
     *     or its existence cannot be determined.
     */
    public function findOriginal(string $id): ?StoredImage
    {
        try {
            return $this->originals->find($id);
        } catch (RuntimeException $exception) {
            throw new OriginalReadException(
                "Could not read original '$id'.",
                previous: $exception,
            );
        }
    }

    /**
     * List published original IDs in case-sensitive lexical order.
     *
     * Originals pending deletion are excluded.
     *
     * Listing requires the default file naming strategy.
     *
     * @return list<string> The unique original IDs, or an empty list
     *     when none are published.
     *
     * @throws UnsupportedOperationException If a custom file namer is configured.
     * @throws OriginalReadException If the originals cannot be listed.
     */
    public function listOriginals(): array
    {
        if (!$this->usesDefaultFileNamer) {
            throw new UnsupportedOperationException(
                'Listing originals requires the default file naming strategy.',
            );
        }

        try {
            return $this->originals->listIds();
        } catch (RuntimeException $exception) {
            throw new OriginalReadException(
                'Could not list stored originals.',
                previous: $exception,
            );
        }
    }

    /**
     * Store or replace a named variant associated with an original image.
     *
     * The associated original must exist and must not be pending deletion.
     *
     * The new version is published only after its image contents have
     * been written successfully.
     *
     * If publication fails, the previously published version remains
     * current. Cleanup of obsolete version files is best-effort.
     *
     * @param string $originalId The associated original image identifier.
     * @param string $variantName The name identifying the variant.
     * @param StoredImage $image The variant image to store.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws UnsupportedMediaTypeException If the media type is unsupported.
     * @throws VariantWriteException If the associated original is unavailable
     *     or the variant cannot be written or published.
     */
    public function storeVariant(
        string $originalId,
        string $variantName,
        StoredImage $image,
    ): void {
        $this->variants->store(
            $originalId,
            $variantName,
            $image,
            $this->mediaTypes->extensionFor($image->mediaType),
        );
    }

    /**
     * Retrieve the current version of a named variant.
     *
     * This operation reads an existing variant without generating
     * or modifying image contents.
     *
     * A missing variant reference returns null. An invalid reference
     * or an unreadable referenced image results in an exception.
     *
     * @param string $originalId The associated original image identifier.
     * @param string $variantName The name identifying the variant.
     *
     * @return StoredImage|null The current variant, or null if absent.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws VariantReadException If the variant cannot be read
     *     or its existence cannot be determined.
     */
    public function findVariant(
        string $originalId,
        string $variantName,
    ): ?StoredImage {
        return $this->variants->find($originalId, $variantName);
    }

    /**
     * List published variant names for an original in case-sensitive lexical order.
     *
     * Listing is independent of the configured variant generators.
     *
     * Listing requires the default file naming strategy.
     *
     * @param string $originalId The associated original image identifier.
     *
     * @return list<string> The unique variant names, or an empty list if none
     *     are published or the original is absent or pending deletion.
     *
     * @throws InvalidArgumentException If the original ID is invalid.
     * @throws UnsupportedOperationException If a custom file namer is configured.
     * @throws VariantReadException If the variants cannot be listed.
     */
    public function listVariants(string $originalId): array
    {
        if (!$this->usesDefaultFileNamer) {
            throw new UnsupportedOperationException(
                'Listing variants requires the default file naming strategy.',
            );
        }

        return $this->variants->listNames($originalId);
    }

    /**
     * Delete an original image and all variants stored for its identifier.
     *
     * A subsequent call resumes a pending deletion if cleanup was
     * interrupted.
     *
     * Variant deletion is independent of generator configuration.
     *
     * @param string $id The original image identifier.
     *
     * @return bool True if deletion was completed, including after resuming it.
     *     False if the original is absent and no deletion is pending.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws OriginalDeletionException If deletion cannot be completed.
     */
    public function deleteOriginal(string $id): bool
    {
        try {
            return $this->originals->delete($id, $this->variants->deleteAll(...));
        } catch (RuntimeException $exception) {
            throw new OriginalDeletionException($id, $exception);
        }
    }

    /**
     * Delete a named variant associated with an original image.
     *
     * The associated original image and all other named variants
     * remain unchanged.
     *
     * The variant reference and its current image file are removed.
     * If removing the image fails after moving its reference,
     * restoration of the reference is attempted.
     *
     * A subsequent call resumes a pending deletion if cleanup
     * was interrupted.
     *
     * @param string $originalId The associated original image identifier.
     * @param string $variantName The name identifying the variant.
     *
     * @return bool True if deletion was completed, including after resuming it.
     *     False if the variant is absent and no deletion is pending.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws VariantDeletionException If the variant cannot be deleted.
     */
    public function deleteVariant(
        string $originalId,
        string $variantName,
    ): bool {
        return $this->variants->delete($originalId, $variantName);
    }
}
