<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem;

use ErrorException;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleFactory;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleFactoryInterface;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleInterface;
use Random\Engine\Secure;
use Random\Randomizer;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem as SymfonyFilesystem;
use Random\RandomException;
use Throwable;

/**
 * Provides low-level filesystem operations for local storage.
 *
 * This component does not manage image identifiers, storage paths,
 * variant references, or concurrency control.
 *
 * Callers are responsible for acquiring the appropriate storage lock
 * when coordinating concurrent filesystem operations.
 *
 * @internal
 */
#[Internal]
final readonly class Filesystem implements FilesystemInterface
{
    private FileHandleFactoryInterface $fileHandleFactory;

    /**
     * @param SymfonyFilesystem $filesystem The Symfony filesystem component.
     * @param Randomizer $randomizer The temporary filename randomizer.
     * @param NativeOperation $nativeOperation The native operation executor.
     * @param FileHandleFactoryInterface|null $fileHandleFactory The file handle factory.
     */
    public function __construct(
        private SymfonyFilesystem $filesystem = new SymfonyFilesystem(),
        private Randomizer $randomizer = new Randomizer(new Secure()),
        private NativeOperation $nativeOperation = new NativeOperation(),
        ?FileHandleFactoryInterface $fileHandleFactory = null,
    ) {
        $this->fileHandleFactory = $fileHandleFactory
            ?? new FileHandleFactory($this->nativeOperation);
    }

    /**
     * Read the complete contents of a file.
     *
     * @param string $path The file path.
     *
     * @return string The file contents.
     *
     * @throws FilesystemException If the file cannot be read.
     */
    public function read(string $path): string
    {
        try {
            return $this->filesystem->readFile($path);
        } catch (IOException $exception) {
            throw new FilesystemException(
                "Could not read the storage file: $path",
                previous: $exception,
            );
        }
    }

    /**
     * Determine whether a filesystem entry exists.
     *
     * Symbolic links are considered existing entries,
     * even when their targets do not exist.
     *
     * @param string $path The filesystem entry path.
     *
     * @return bool Whether the entry exists.
     *
     * @throws FilesystemException If existence cannot be checked.
     */
    public function exists(string $path): bool
    {
        clearstatcache(true, $path);

        try {
            return $this->filesystem->exists($path) || is_link($path);
        } catch (IOException $exception) {
            throw new FilesystemException(
                "Could not check the existence of the storage entry: $path",
                previous: $exception,
            );
        }
    }

    /**
     * Determine whether an entry is a regular file.
     *
     * Symbolic links are not considered regular files,
     * regardless of their targets.
     *
     * @param string $path The filesystem entry path.
     *
     * @return bool Whether the entry is a regular file.
     */
    public function isFile(string $path): bool
    {
        return !$this->isSymbolicLink($path) && is_file($path);
    }

    /**
     * Determine whether an entry is a directory.
     *
     * Symbolic links are not considered directories,
     * regardless of their targets.
     *
     * @param string $path The filesystem entry path.
     *
     * @return bool Whether the entry is a directory.
     */
    public function isDirectory(string $path): bool
    {
        return !$this->isSymbolicLink($path) && is_dir($path);
    }

    /**
     * Determine whether an entry is a symbolic link.
     *
     * Dangling symbolic links are also recognized.
     *
     * @param string $path The filesystem entry path.
     *
     * @return bool Whether the entry is a symbolic link.
     */
    public function isSymbolicLink(string $path): bool
    {
        clearstatcache(true, $path);

        return is_link($path);
    }

    /**
     * List the immediate entries of a directory.
     *
     * Entry names are returned in ascending lexical order.
     * Hidden entries are included, except for "." and "..".
     *
     * Symbolic links to directories are not accepted.
     *
     * @param string $path The directory path.
     *
     * @return list<string> The directory entry names.
     *
     * @throws FilesystemException If the directory cannot be listed.
     */
    public function listEntries(string $path): array
    {
        if (!$this->isDirectory($path)) {
            throw new FilesystemException(
                "The storage entry is not a directory: $path",
            );
        }

        try {
            $entries = $this->nativeOperation->execute(
                static fn (): array|false => scandir(
                    $path,
                    SCANDIR_SORT_NONE,
                ),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                "Could not list the storage directory: $path",
                previous: $exception,
            );
        }

        if ($entries === false) {
            throw new FilesystemException(
                "Could not list the storage directory: $path",
            );
        }

        $entries = array_values(
            array_filter(
                $entries,
                static fn (string $entry): bool =>
                    $entry !== '.' && $entry !== '..',
            ),
        );

        sort($entries, SORT_STRING);

        return $entries;
    }

    /**
     * Remove an empty directory.
     *
     * Missing directories, non-empty directories, regular files,
     * and symbolic links are not accepted.
     *
     * Recursive directory removal is not supported.
     *
     * @param string $path The directory path.
     *
     * @throws FilesystemException If the directory cannot be removed.
     */
    public function removeDirectory(string $path): void
    {
        if (!$this->isDirectory($path)) {
            throw new FilesystemException(
                "The storage entry is not a directory: $path",
            );
        }

        try {
            $removed = $this->nativeOperation->execute(
                static fn (): bool => rmdir($path),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                "Could not remove the storage directory: $path",
                previous: $exception,
            );
        }

        if (!$removed) {
            throw new FilesystemException(
                "Could not remove the storage directory: $path",
            );
        }
    }

    /**
     * Write a file using atomic publication.
     *
     * @param string $path The destination file path.
     * @param string $bytes The file contents.
     * @param bool $replace Whether an existing file may be replaced.
     *
     * @throws FilesystemException If the file cannot be written or published.
     * @throws Throwable
     */
    public function write(string $path, string $bytes, bool $replace): void
    {
        $temporaryPath = $this->generateTemporaryPath($path);
        $handle = $this->createTemporaryFile($temporaryPath);

        try {
            try {
                $this->writeTemporaryFile($handle, $bytes, $path);
                $this->flushTemporaryFile($handle, $path);
            } catch (Throwable $exception) {
                try {
                    $this->closeTemporaryFile($handle);
                } catch (Throwable) {
                    // Preserve the primary write or flush failure.
                }

                throw $exception;
            }

            $this->closeTemporaryFile($handle);

            $this->publishTemporaryFile(
                $temporaryPath,
                $path,
                $replace,
            );
        } finally {
            $this->cleanupTemporaryFile($temporaryPath);
        }
    }

    /**
     * Move a filesystem entry without replacing an existing destination.
     *
     * Callers must hold the appropriate exclusive storage lock to prevent
     * concurrent modifications by cooperating storage operations.
     *
     * @param string $source The source path.
     * @param string $destination The destination path.
     *
     * @throws FilesystemException If the destination already exists
     *                             or the entry cannot be moved.
     */
    public function move(string $source, string $destination): void
    {
        if ($this->exists($destination)) {
            throw new FilesystemException(
                "The destination storage entry already exists: $destination",
            );
        }

        try {
            $moved = $this->nativeOperation->execute(
                static fn (): bool => rename($source, $destination),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                "Could not move the storage entry from '$source' to '$destination'.",
                previous: $exception,
            );
        }

        if (!$moved) {
            throw new FilesystemException(
                "Could not move the storage entry from '$source' to '$destination'.",
            );
        }
    }

    /**
     * Delete a filesystem entry using the underlying unlink operation.
     *
     * @param string $path The path of the entry to delete.
     *
     * @throws FilesystemException If the entry cannot be deleted.
     */
    public function delete(string $path): void
    {
        try {
            $deleted = $this->nativeOperation->execute(
                static fn (): bool => unlink($path),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                "Could not delete the storage file: $path",
                previous: $exception,
            );
        }

        if (!$deleted) {
            throw new FilesystemException(
                "Could not delete the storage file: $path",
            );
        }
    }

    /**
     * Ensure that a directory and its parents exist.
     *
     * Newly created directories request owner-only permissions on Unix
     * systems, subject to the process umask.
     *
     * @param string $path The directory path.
     *
     * @throws FilesystemException If the directory cannot be created.
     */
    public function ensureDirectory(string $path): void
    {
        try {
            $this->filesystem->mkdir($path, 0700);
        } catch (IOException $exception) {
            throw new FilesystemException(
                "Could not create the storage directory: $path",
                previous: $exception,
            );
        }
    }

    /**
     * Generate a temporary file path in the destination directory.
     *
     * @param string $path The destination file path.
     *
     * @return string The generated temporary file path.
     *
     * @throws FilesystemException If random bytes cannot be generated.
     */
    private function generateTemporaryPath(string $path): string
    {
        try {
            return dirname($path)
                . DIRECTORY_SEPARATOR
                . '.'
                . bin2hex($this->randomizer->getBytes(16))
                . '.tmp';
        } catch (RandomException $exception) {
            throw new FilesystemException(
                "Could not generate a temporary storage path for: $path",
                previous: $exception,
            );
        }
    }

    /**
     * Exclusively create a temporary file with owner-only permissions.
     *
     * Ownership of the native resource is transferred to the file
     * handle only after successful factory creation.
     *
     * @param string $path The temporary file path.
     *
     * @return FileHandleInterface The opened temporary file handle.
     *
     * @throws FilesystemException If the temporary file cannot be created.
     * @throws Throwable If the file handle factory fails.
     */
    private function createTemporaryFile(string $path): FileHandleInterface
    {
        $previousUmask = umask(0077);

        try {
            $handle = $this->nativeOperation->execute(
                static fn () => fopen($path, 'xb'),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                "Could not create a temporary storage file: $path",
                previous: $exception,
            );
        } finally {
            umask($previousUmask);
        }

        if ($handle === false) {
            throw new FilesystemException(
                "Could not create a temporary storage file: $path",
            );
        }

        try {
            return $this->fileHandleFactory->create($handle);
        } catch (Throwable $exception) {
            try {
                if (is_resource($handle)) {
                    $this->nativeOperation->execute(
                        static fn (): bool => fclose($handle),
                    );
                }
            } catch (Throwable) {
                // Preserve the original factory failure.
            } finally {
                $this->cleanupTemporaryFile($path);
            }

            throw $exception;
        }
    }

    /**
     * Write the complete contents to an opened temporary file.
     *
     * @param FileHandleInterface $handle The opened file handle.
     * @param string $bytes The file contents.
     * @param string $path The destination file path.
     *
     * @throws FilesystemException If the contents cannot be written completely.
     */
    private function writeTemporaryFile(
        FileHandleInterface $handle,
        string $bytes,
        string $path,
    ): void {
        try {
            $handle->write($bytes);
        } catch (FilesystemException $exception) {
            throw new FilesystemException(
                "Could not write the storage file: $path",
                previous: $exception,
            );
        }
    }

    /**
     * Atomically publish a temporary file to its destination.
     *
     * @param string $temporaryPath The temporary file path.
     * @param string $path The destination file path.
     * @param bool $replace Whether an existing file may be replaced.
     *
     * @throws FilesystemException If the file cannot be published.
     */
    private function publishTemporaryFile(
        string $temporaryPath,
        string $path,
        bool $replace,
    ): void {
        try {
            $published = $this->nativeOperation->execute(
                static fn (): bool => $replace
                    ? rename($temporaryPath, $path)
                    : link($temporaryPath, $path),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                "Could not publish the storage file: $path",
                previous: $exception,
            );
        }

        if (!$published) {
            throw new FilesystemException(
                "Could not publish the storage file: $path",
            );
        }
    }

    /**
     * Close an opened temporary file handle.
     *
     * @param FileHandleInterface $handle The opened file handle.
     *
     * @throws FilesystemException If the file handle cannot be closed.
     */
    private function closeTemporaryFile(FileHandleInterface $handle): void
    {
        $handle->close();
    }

    /**
     * Attempt to remove a temporary filesystem entry.
     *
     * Cleanup failures must not replace the primary operation failure
     * or invalidate an already successful file publication.
     *
     * @param string $path The temporary file path.
     */
    private function cleanupTemporaryFile(string $path): void
    {
        try {
            if (
                !$this->isSymbolicLink($path)
                && !$this->isFile($path)
            ) {
                return;
            }

            $this->delete($path);
        } catch (FilesystemException) {
            // Temporary file cleanup is a best-effort operation.
        }
    }

    /**
     * Flush buffered data from an opened temporary file.
     *
     * @param FileHandleInterface $handle The opened file handle.
     * @param string $path The destination file path.
     *
     * @throws FilesystemException If the file cannot be flushed.
     */
    private function flushTemporaryFile(
        FileHandleInterface $handle,
        string $path,
    ): void {
        try {
            $handle->flush();
        } catch (FilesystemException $exception) {
            throw new FilesystemException(
                "Could not flush the storage file: $path",
                previous: $exception,
            );
        }
    }
}
