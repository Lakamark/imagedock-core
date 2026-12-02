<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantRestorationException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Core\Storage\Local\Filesystem\FilesystemInterface;
use InvalidArgumentException;
use Random\RandomException;
use RuntimeException;

/**
 * Manages named image variants on the local filesystem.
 *
 * Variants are stored as versioned files. A reference file identifies
 * the current version of each named variant.
 *
 * Concurrent reads and mutations are coordinated through the shared
 * storage lock.
 *
 * @internal
 */
#[Internal]
final readonly class LocalVariantStorage
{
    /**
     * @param StoragePaths $paths The storage path resolver.
     * @param FilesystemInterface $filesystem The filesystem operations.
     * @param StorageLock $lock The shared storage lock.
     * @param MediaTypeRegistry $mediaTypes The supported media type registry.
     * @param LocalOriginalStorage $originals The original storage used to check availability.
     */
    public function __construct(
        private StoragePaths $paths,
        private FilesystemInterface $filesystem,
        private StorageLock $lock,
        private MediaTypeRegistry $mediaTypes,
        private LocalOriginalStorage $originals,
    ) {
    }

    /**
     * Store or replace a named variant for an available original.
     *
     * The original must exist and have no pending deletion. This check
     * and variant publication run under the same exclusive storage lock.
     * Any pending deletion of the named variant is completed before
     * publishing its new version.
     *
     * @param string $originalId The associated original image ID.
     * @param string $variantName The variant name.
     * @param StoredImage $image The variant image to store.
     * @param string $extension The resolved file extension.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws VariantWriteException If the original is unavailable or storage fails.
     */
    public function store(
        string $originalId,
        string $variantName,
        StoredImage $image,
        string $extension,
    ): void {
        $basePath = $this->paths->variantBasePath(
            $originalId,
            $variantName,
        );

        $referencePath = $basePath . '.current';
        $tombstonePath = $basePath . '.deleting';

        try {
            $this->assertVariantDirectoriesAreValid($originalId);

            $this->lock->execute(
                LOCK_EX,
                function () use (
                    $originalId,
                    $basePath,
                    $referencePath,
                    $tombstonePath,
                    $extension,
                    $image,
                ): void {
                    if (!$this->originals->isAvailableForVariant($originalId)) {
                        throw new RuntimeException(
                            "Original '$originalId' is missing or pending deletion.",
                        );
                    }

                    $this->filesystem->ensureDirectory(dirname($basePath));

                    $previousVersion = $this->readVariantReference($referencePath);

                    if (
                        $previousVersion !== null
                        && $this->filesystem->exists($tombstonePath)
                    ) {
                        throw new RuntimeException(
                            "A pending variant deletion already exists: $tombstonePath",
                        );
                    }

                    $this->resumeDeletion($basePath, $tombstonePath);

                    $version = bin2hex(random_bytes(16)) . '.' . $extension;
                    $imagePath = $basePath . '-' . $version;

                    $this->filesystem->write(
                        $imagePath,
                        $image->bytes,
                        replace: false,
                    );

                    try {
                        $this->filesystem->write(
                            $referencePath,
                            $version,
                            replace: true,
                        );
                    } catch (RuntimeException $exception) {
                        $this->cleanupVersion($imagePath);

                        throw $exception;
                    }

                    if ($previousVersion !== null) {
                        $this->cleanupVersion($basePath . '-' . $previousVersion);
                    }
                },
            );
        } catch (RuntimeException | RandomException $exception) {
            throw new VariantWriteException(
                "Could not store variant '$variantName' for original '$originalId'.",
                previous: $exception,
            );
        }
    }

    /**
     * Find the current version of a named variant.
     *
     * @param string $originalId The associated original image ID.
     * @param string $variantName The variant name.
     *
     * @return StoredImage|null The current variant, or null if not found.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws VariantReadException If the variant cannot be read.
     */
    public function find(
        string $originalId,
        string $variantName,
    ): ?StoredImage {
        $basePath = $this->paths->variantBasePath(
            $originalId,
            $variantName,
        );

        $referencePath = $basePath . '.current';

        try {
            $this->assertVariantDirectoriesAreValid($originalId);

            if (!$this->isInitialized()) {
                return null;
            }

            return $this->lock->execute(
                LOCK_SH,
                function () use ($basePath, $referencePath): ?StoredImage {
                    $version = $this->readVariantReference($referencePath);

                    if ($version === null) {
                        return null;
                    }

                    $extension = pathinfo($version, PATHINFO_EXTENSION);

                    $mediaType = $this->mediaTypes->mediaTypeFor($extension);

                    if ($mediaType === null) {
                        throw new RuntimeException(
                            "Unknown stored variant extension: $extension",
                        );
                    }

                    return new StoredImage(
                        $this->filesystem->read($basePath . '-' . $version),
                        $mediaType,
                    );
                },
            );
        } catch (RuntimeException $exception) {
            throw new VariantReadException(
                "Could not read variant '$variantName' for original '$originalId'.",
                previous: $exception,
            );
        }
    }

    /**
     * List published variant names using the default file naming strategy.
     *
     * @param string $originalId The associated original image ID.
     * @return list<string> The variant names in lexical order.
     * @throws InvalidArgumentException If the original ID is invalid.
     * @throws VariantReadException If the stored variants cannot be listed.
     */
    public function listNames(string $originalId): array
    {
        $directory = $this->paths->variantDirectory($originalId);

        try {
            $this->assertVariantDirectoriesAreValid($originalId);

            if (!$this->isInitialized()) {
                return [];
            }

            return $this->lock->execute(
                LOCK_SH,
                function () use ($originalId, $directory): array {
                    if (
                        !$this->originals->isAvailableForVariant($originalId)
                        || !$this->filesystem->exists($directory)
                    ) {
                        return [];
                    }

                    $entries = $this->filesystem->listEntries($directory);

                    $names = [];

                    foreach ($entries as $entry) {
                        if (preg_match('/\A([A-Za-z0-9_-]+)\.current\z/', $entry, $matches) !== 1) {
                            continue;
                        }

                        $name = $matches[1];
                        $basePath = $directory . DIRECTORY_SEPARATOR . $name;
                        $pendingPath = $basePath . '.deleting';

                        if ($this->filesystem->exists($pendingPath)) {
                            throw new RuntimeException(
                                "Conflicting variant references: $basePath",
                            );
                        }

                        $version = $this->readVariantReference($basePath . '.current');

                        if (
                            $version === null
                            || $this->mediaTypes->mediaTypeFor(pathinfo($version, PATHINFO_EXTENSION)) === null
                            || !$this->filesystem->isFile($basePath . '-' . $version)
                        ) {
                            throw new RuntimeException(
                                "Invalid published variant: $basePath",
                            );
                        }

                        $names[] = $name;
                    }

                    sort($names, SORT_STRING);

                    return $names;
                },
            );
        } catch (RuntimeException $exception) {
            throw new VariantReadException(
                "Could not list variants for original '$originalId'.",
                previous: $exception,
            );
        }
    }

    /**
     * Delete a named variant or resume an interrupted deletion.
     *
     * The original image and all other variants remain unchanged.
     * Before deleting the image, its current reference is moved to
     * a persistent deletion marker.
     *
     * If image deletion fails, restoration of the current reference
     * is attempted. An interrupted deletion can be resumed using
     * the remaining deletion marker.
     *
     * @param string $originalId The associated original image ID.
     * @param string $variantName The variant name.
     *
     * @return bool True if deletion was completed, false if neither
     *              the current reference nor a deletion marker exists.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws VariantDeletionException If deletion or recovery fails.
     */
    public function delete(
        string $originalId,
        string $variantName,
    ): bool {
        $basePath = $this->paths->variantBasePath(
            $originalId,
            $variantName,
        );

        $referencePath = $basePath . '.current';
        $tombstonePath = $basePath . '.deleting';

        try {
            $this->assertVariantDirectoriesAreValid($originalId);

            if (!$this->isInitialized()) {
                return false;
            }

            return $this->lock->execute(
                LOCK_EX,
                function () use ($basePath, $referencePath, $tombstonePath): bool {
                    $version = $this->readVariantReference($referencePath);

                    if ($version === null) {
                        return $this->resumeDeletion($basePath, $tombstonePath);
                    }

                    if ($this->filesystem->exists($tombstonePath)) {
                        throw new RuntimeException(
                            "A pending variant deletion already exists: $tombstonePath",
                        );
                    }

                    $imagePath = $basePath . '-' . $version;

                    if (!$this->filesystem->isFile($imagePath)) {
                        throw new RuntimeException(
                            "Variant file does not exist or is not a regular file: $imagePath",
                        );
                    }

                    $this->filesystem->move($referencePath, $tombstonePath);

                    try {
                        $this->filesystem->delete($imagePath);
                    } catch (RuntimeException $deletionFailure) {
                        try {
                            $this->filesystem->move(
                                $tombstonePath,
                                $referencePath,
                            );
                        } catch (RuntimeException $restorationFailure) {
                            throw new VariantRestorationException(
                                $deletionFailure,
                                $restorationFailure,
                            );
                        }

                        throw $deletionFailure;
                    }

                    $this->filesystem->delete($tombstonePath);

                    return true;
                },
            );
        } catch (RuntimeException $exception) {
            throw new VariantDeletionException(
                "Could not delete variant '$variantName' for original '$originalId'.",
                previous: $exception,
            );
        }
    }

    /**
     * Remove the stored variants and their directory for one original.
     *
     * Cleanup includes current references, deletion markers, versioned
     * images, and recognizable temporary files. The caller must hold
     * the exclusive storage lock throughout the operation.
     *
     * @param string $originalId The original image identifier.
     * @throws InvalidArgumentException If the original ID is invalid.
     * @throws RuntimeException If an unexpected entry is found or cleanup fails.
     */
    public function deleteAll(string $originalId): void
    {
        $directory = $this->paths->variantDirectory($originalId);
        $this->assertVariantDirectoriesAreValid($originalId);

        if (!$this->filesystem->exists($directory)) {
            return;
        }

        $entries = $this->filesystem->listEntries($directory);

        $filePattern = '/\A(?:[A-Za-z0-9_-]+\.(?:current|deleting)'
            . '|[A-Za-z0-9_-]+-[a-f0-9]{32}\.[a-z0-9]+'
            . '|\.[a-f0-9]{32}\.tmp)\z/';

        foreach ($entries as $entry) {
            $path = $directory . DIRECTORY_SEPARATOR . $entry;

            if (
                preg_match($filePattern, $entry) !== 1
                || !$this->filesystem->isFile($path)
            ) {
                throw new RuntimeException(
                    "Unexpected entry in the variant directory: $path",
                );
            }

            $this->filesystem->delete($path);
        }

        $this->filesystem->removeDirectory($directory);
    }

    /**
     * Read and validate a stored variant reference.
     *
     * @param string $path The variant reference file path.
     * @return string|null The referenced version, or null if absent.
     * @throws RuntimeException If the reference is invalid, unreadable,
     *     or points to an unsupported filesystem entry.
     */
    private function readVariantReference(string $path): ?string
    {
        if ($this->filesystem->isSymbolicLink($path)) {
            throw new RuntimeException(
                "The variant reference must not be a symbolic link: $path",
            );
        }

        if (!$this->filesystem->exists($path)) {
            return null;
        }

        if (!$this->filesystem->isFile($path)) {
            throw new RuntimeException(
                "The variant reference must be a regular file: $path",
            );
        }

        $version = $this->filesystem->read($path);

        if (preg_match('/\A[a-f0-9]{32}\.[a-z0-9]+\z/', $version) !== 1) {
            throw new RuntimeException(
                "Invalid variant reference: $path",
            );
        }

        return $version;
    }

    /**
     * Determine whether the storage contains initialization artifacts.
     *
     * This check does not validate storage integrity or guarantee
     * that the internal lock is accessible.
     */
    private function isInitialized(): bool
    {
        return $this->filesystem->exists($this->paths->lockPath())
            || $this->filesystem->isDirectory($this->paths->originalsDirectory())
            || $this->filesystem->isDirectory($this->paths->variantsDirectory());
    }

    /**
     * Resume an interrupted variant deletion.
     *
     * The tombstone identifies the exact image version to remove.
     * If the image has already been removed, only the tombstone
     * needs to be deleted.
     *
     * This method must be called while holding the exclusive storage lock.
     *
     * @param string $basePath The variant base path.
     * @param string $tombstonePath The persistent deletion marker path.
     *
     * @return bool True if deletion was completed, false if no tombstone exists.
     *
     * @throws RuntimeException If the tombstone is invalid or deletion fails.
     */
    private function resumeDeletion(
        string $basePath,
        string $tombstonePath,
    ): bool {
        $version = $this->readVariantReference($tombstonePath);

        if ($version === null) {
            return false;
        }

        $imagePath = $basePath . '-' . $version;

        if ($this->filesystem->exists($imagePath)) {
            $this->filesystem->delete($imagePath);
        }

        $this->filesystem->delete($tombstonePath);

        return true;
    }

    /**
     * Attempt to remove an unused variant version.
     *
     * Cleanup failures must not mask a publication failure or invalidate
     * an already successful publication.
     *
     * @param string $path The unused version path.
     */
    private function cleanupVersion(string $path): void
    {
        try {
            $this->filesystem->delete($path);
        } catch (RuntimeException) {
            // Version cleanup is a best-effort operation.
        }
    }

    /**
     * Validate the variants directory and the subdirectory for an original.
     *
     * Missing directories are allowed. Existing entries must be directories.
     * Symbolic links are rejected at both levels, including dangling links.
     *
     * @param string $originalId The ID of the original associated with the variants.
     *
     * @throws FilesystemException If either path is a symbolic link or an existing
     *                             entry is not a directory.
     */
    private function assertVariantDirectoriesAreValid(string $originalId): void
    {
        $variantsDirectory = $this->paths->variantsDirectory();
        $originalDirectory = $this->paths->variantDirectory($originalId);

        if (
            $this->filesystem->isSymbolicLink($variantsDirectory)
            || $this->filesystem->isSymbolicLink($originalDirectory)
        ) {
            throw new FilesystemException(
                'The variant storage directories must not be symbolic links.',
            );
        }

        foreach ([$variantsDirectory, $originalDirectory] as $directory) {
            if (
                $this->filesystem->exists($directory)
                && !$this->filesystem->isDirectory($directory)
            ) {
                throw new FilesystemException(
                    "The variant storage path is not a valid directory: $directory",
                );
            }
        }
    }
}
