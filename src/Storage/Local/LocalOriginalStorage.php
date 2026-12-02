<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Original\OriginalAlreadyExistsException;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Storage\Local\Filesystem\FilesystemInterface;
use InvalidArgumentException;
use RuntimeException;

/**
 * Manages original images stored on the local filesystem.
 *
 * Original images are stored under unique identifiers and cannot
 * be overwritten through the store operation.
 *
 * Filesystem operations are delegated to the filesystem abstraction.
 * Concurrent storage operations are coordinated through a shared
 * storage lock.
 *
 * @internal
 */
#[Internal]
final readonly class LocalOriginalStorage
{
    /**
     * @param StoragePaths $paths The storage path resolver.
     * @param FilesystemInterface $filesystem The filesystem operations.
     * @param StorageLock $lock The shared storage lock.
     * @param MediaTypeRegistry $mediaTypes The supported media type registry.
     */
    public function __construct(
        private StoragePaths $paths,
        private FilesystemInterface $filesystem,
        private StorageLock $lock,
        private MediaTypeRegistry $mediaTypes,
    ) {
    }

    /**
     * Store a complete original under an unused ID.
     *
     * An identifier reserved by a pending deletion cannot be reused.
     *
     * @param string $id The original image ID.
     * @param StoredImage $image The image to store.
     * @param string $extension The resolved file extension.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws OriginalAlreadyExistsException If the identifier already exists
     *                                       or is reserved by a pending deletion.
     * @throws RuntimeException If the original cannot be stored.
     */
    public function store(
        string $id,
        StoredImage $image,
        string $extension,
    ): void {
        $basePath = $this->paths->originalBasePath($id);
        $directory = $this->paths->originalsDirectory();

        if ($this->filesystem->isSymbolicLink($directory)) {
            throw new FilesystemException(
                'The originals directory must not be a symbolic link.',
            );
        }

        $this->assertOriginalsDirectoryIsNotSymlink($directory);
        $this->filesystem->ensureDirectory(dirname($basePath));

        $this->lock->execute(
            LOCK_EX,
            function () use ($basePath, $extension, $id, $image): void {
                if (
                    $this->findOriginalFile($basePath) !== null
                    || $this->findPendingDeletion($basePath) !== null
                ) {
                    throw new OriginalAlreadyExistsException($id);
                }

                $this->filesystem->write(
                    $basePath . '.' . $extension,
                    $image->bytes,
                    replace: false,
                );
            },
        );
    }

    /**
     * Find an original image by its ID.
     *
     * @param string $id The original image ID.
     *
     * @return StoredImage|null The stored image, or null if not found.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws RuntimeException If the original cannot be read.
     */
    public function find(string $id): ?StoredImage
    {
        $basePath = $this->paths->originalBasePath($id);
        $directory = $this->paths->originalsDirectory();
        $this->assertOriginalsDirectoryIsNotSymlink($directory);

        if (!$this->filesystem->exists($directory)) {
            return null;
        }

        if (!$this->filesystem->isDirectory($directory)) {
            throw new FilesystemException(
                "The originals storage path is not a valid directory: $directory",
            );
        }

        $file = $this->findOriginalFile($basePath);

        if ($file === null) {
            return null;
        }

        return new StoredImage(
            $this->filesystem->read($file['path']),
            $file['mediaType'],
        );
    }

    /**
     * List published original IDs using the default file naming strategy.
     *
     * Only regular files with supported extensions are included.
     * Symbolic links and deletion markers are excluded.
     *
     * @return list<string> The unique original IDs in ascending lexical order.
     *
     * @throws RuntimeException If the storage cannot be listed.
     */
    public function listIds(): array
    {
        $directory = $this->paths->originalsDirectory();
        $this->assertOriginalsDirectoryIsNotSymlink($directory);

        if (!$this->filesystem->exists($directory)) {
            return [];
        }

        return $this->lock->execute(
            LOCK_SH,
            function () use ($directory): array {
                $entries = $this->filesystem->listEntries($directory);

                $ids = [];

                foreach ($entries as $entry) {
                    if (
                        preg_match(
                            '/\A([A-Za-z0-9_-]+)\.([a-z0-9]+)\z/',
                            $entry,
                            $matches,
                        ) !== 1
                    ) {
                        continue;
                    }

                    [, $id, $extension] = $matches;

                    $path = $directory . DIRECTORY_SEPARATOR . $entry;

                    if (
                        $this->mediaTypes->mediaTypeFor($extension) !== null
                        && $this->filesystem->isFile($path)
                    ) {
                        $ids[] = $id;
                    }
                }

                $ids = array_unique($ids);
                sort($ids, SORT_STRING);

                return $ids;
            },
        );
    }

    /**
     * Delete an original and its variants under the exclusive storage lock.
     *
     * The original is moved to a persistent deletion marker before variant
     * cleanup. The marker is removed after cleanup succeeds so a subsequent
     * call can resume an interrupted deletion.
     *
     * @param string $id The original image identifier.
     * @param callable(string): void $deleteVariants Cleans up variants while
     *                                               the exclusive storage lock
     *                                               is held.
     *
     * @return bool True if deletion was completed, including after resuming it.
     *              False if the original is absent and no deletion is pending.
     *
     * @throws InvalidArgumentException If a storage path segment is invalid.
     * @throws RuntimeException If a conflicting state is detected
     *                          or deletion cannot be completed.
     */
    public function delete(string $id, callable $deleteVariants): bool
    {
        $basePath = $this->paths->originalBasePath($id);
        $directory = $this->paths->originalsDirectory();
        $this->assertOriginalsDirectoryIsNotSymlink($directory);

        if (!$this->filesystem->exists($directory)) {
            return false;
        }

        if (!$this->filesystem->isDirectory($directory)) {
            throw new RuntimeException(
                "The originals storage path is not a valid directory: $directory",
            );
        }

        return $this->lock->execute(
            LOCK_EX,
            function () use ($basePath, $id, $deleteVariants): bool {
                $file = $this->findOriginalFile($basePath);
                $pendingPath = $this->findPendingDeletion($basePath);

                if ($file !== null && $pendingPath !== null) {
                    throw new RuntimeException(
                        "Original '$id' has both a published file and a pending deletion.",
                    );
                }

                if ($pendingPath === null) {
                    if ($file === null) {
                        return false;
                    }

                    $pendingPath = $file['path'] . '.deleting';

                    $this->filesystem->move(
                        $file['path'],
                        $pendingPath,
                    );
                }

                $deleteVariants($id);

                $this->filesystem->delete($pendingPath);

                return true;
            },
        );
    }

    /**
     * Check whether the original is available for variant operations.
     *
     * The caller must hold a shared or exclusive storage lock,
     * depending on the operation being performed.
     *
     * Variant publication requires an exclusive storage lock.
     *
     * @param string $id The original image identifier.
     *
     * @return bool True if the original exists and no deletion is pending.
     *
     * @throws InvalidArgumentException If the original path is invalid.
     * @throws RuntimeException If the original or deletion marker is invalid.
     */
    public function isAvailableForVariant(string $id): bool
    {
        $basePath = $this->paths->originalBasePath($id);

        $this->assertOriginalsDirectoryIsNotSymlink(
            $this->paths->originalsDirectory(),
        );

        return $this->findOriginalFile($basePath) !== null
            && $this->findPendingDeletion($basePath) === null;
    }

    /**
     * Find the original across all configured extensions.
     *
     * @param string $basePath The original path without its extension.
     *
     * @return array{path: string, mediaType: string}|null
     *     The original file information, or null if no original exists.
     *
     * @throws RuntimeException If an original path contains an invalid
     *                          filesystem entry or a symbolic link.
     */
    private function findOriginalFile(string $basePath): ?array
    {
        foreach ($this->mediaTypes->extensions() as $mediaType => $extension) {
            $path = $basePath . '.' . $extension;

            if (!$this->filesystem->exists($path)) {
                continue;
            }

            if (!$this->filesystem->isFile($path)) {
                throw new RuntimeException(
                    "The original must be a regular file: $path",
                );
            }

            return [
                'path' => $path,
                'mediaType' => $mediaType,
            ];
        }

        return null;
    }

    /**
     * Find the deletion marker across all configured original file extensions.
     *
     * @param string $basePath The original path without its file extension.
     *
     * @return string|null The marker path, or null if no marker exists.
     *
     * @throws RuntimeException If a marker is invalid or multiple markers exist.
     */
    private function findPendingDeletion(string $basePath): ?string
    {
        $pendingPath = null;

        foreach ($this->mediaTypes->extensions() as $extension) {
            $path = $basePath . '.' . $extension . '.deleting';

            if (!$this->filesystem->exists($path)) {
                continue;
            }

            if (
                !$this->filesystem->isFile($path)
                || $pendingPath !== null
            ) {
                throw new RuntimeException(
                    "Invalid or conflicting original deletion marker: $path",
                );
            }

            $pendingPath = $path;
        }

        return $pendingPath;
    }

    /**
     * Reject symbolic links at the originals directory path.
     *
     * Dangling symbolic links are also rejected. A missing directory is allowed.
     *
     * @param string $directory The resolved path to the originals directory.
     *
     * @throws FilesystemException If the path is a symbolic link.
     */
    private function assertOriginalsDirectoryIsNotSymlink(string $directory): void
    {
        if ($this->filesystem->isSymbolicLink($directory)) {
            throw new FilesystemException(
                'The originals directory must not be a symbolic link.',
            );
        }
    }
}
