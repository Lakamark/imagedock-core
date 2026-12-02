<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Storage\FilesystemException;

/**
 * Defines the filesystem operations required by local storage components.
 *
 * Implementations provide low-level filesystem access without managing
 * image storage policies, locking, or deletion recovery.
 *
 * Callers are responsible for acquiring the appropriate storage lock
 * when coordinating concurrent filesystem operations.
 *
 * Storage consistency cannot be guaranteed when external processes
 * bypass the locking protocol or use incompatible locking mechanisms.
 *
 * @internal
 */
#[Internal]
interface FilesystemInterface
{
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
    public function exists(string $path): bool;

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
    public function isFile(string $path): bool;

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
    public function isDirectory(string $path): bool;

    /**
     * Determine whether an entry is a symbolic link.
     *
     * Dangling symbolic links are also recognized.
     *
     * @param string $path The filesystem entry path.
     *
     * @return bool Whether the entry is a symbolic link.
     */
    public function isSymbolicLink(string $path): bool;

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
    public function listEntries(string $path): array;

    /**
     * Read the complete contents of a file.
     *
     * @param string $path The file path.
     *
     * @return string The complete file contents.
     *
     * @throws FilesystemException If the file cannot be read.
     */
    public function read(string $path): string;

    /**
     * Write and publish a file.
     *
     * The contents must be written completely before publication.
     * An existing destination must not be replaced unless explicitly
     * permitted by the caller.
     *
     * Missing parent directories are not created automatically.
     *
     * Temporary file cleanup is performed on a best-effort basis.
     * A cleanup failure must not replace the primary operation failure
     * or invalidate an already successful publication.
     *
     * @param string $path The destination file path.
     * @param string $bytes The binary contents to write.
     * @param bool $replace Whether an existing destination may be replaced.
     *
     * @throws FilesystemException If the file cannot be written or published.
     */
    public function write(
        string $path,
        string $bytes,
        bool $replace,
    ): void;

    /**
     * Ensure that a directory exists.
     *
     * Missing parent directories are created when necessary.
     * Existing directories and their contents are preserved.
     *
     * @param string $path The directory path.
     *
     * @throws FilesystemException If the directory cannot be created.
     */
    public function ensureDirectory(string $path): void;

    /**
     * Move a filesystem entry without intentionally replacing
     * an existing destination.
     *
     * The destination must not exist, including as a dangling
     * symbolic link.
     *
     * Callers must hold a compatible exclusive storage lock
     * when coordinating concurrent storage operations.
     *
     * Protection against destination replacement is not guaranteed
     * when external processes bypass the locking protocol.
     *
     * Atomic movement is not guaranteed across different filesystems.
     *
     * @param string $source The source path.
     * @param string $destination The destination path.
     *
     * @throws FilesystemException If the destination already exists
     *                             or the entry cannot be moved.
     */
    public function move(string $source, string $destination): void;

    /**
     * Delete a file or symbolic link.
     *
     * A missing entry is considered a deletion failure.
     * Symbolic links are removed without deleting their targets.
     * Recursive directory deletion is not supported.
     *
     * @param string $path The path of the entry to delete.
     *
     * @throws FilesystemException If the entry cannot be deleted.
     */
    public function delete(string $path): void;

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
    public function removeDirectory(string $path): void;
}
