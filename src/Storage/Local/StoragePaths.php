<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Contracts\Storage\Naming\FileNamerInterface;
use InvalidArgumentException;
use Symfony\Component\Filesystem\Path;

/**
 * Resolves and validates filesystem paths for local image storage.
 *
 * This component defines the directory layout and delegates image
 * naming to the configured file namer.
 *
 * It does not create directories, access stored files,
 * or coordinate concurrent operations.
 *
 * @internal
 */
#[Internal]
final readonly class StoragePaths
{
    private const string LOCK_FILENAME = '.imagedock.lock';

    private string $root;

    /**
     * @param string $root The storage root directory.
     *     Relative paths are anchored to the working directory at construction.
     * @param FileNamerInterface $fileNamer The image naming strategy.
     * @param string $originalsDirectory The original images directory name.
     * @param string $variantsDirectory The variant images directory name.
     *
     * @throws InvalidArgumentException If the directory configuration is invalid.
     */
    public function __construct(
        string $root,
        private FileNamerInterface $fileNamer,
        private string $originalsDirectory,
        private string $variantsDirectory,
    ) {
        if ($root === '') {
            throw new InvalidArgumentException(
                'The storage root must not be empty.',
            );
        }

        if (str_contains($root, "\0")) {
            throw new InvalidArgumentException(
                'The storage root must not contain a null byte.',
            );
        }

        if (
            preg_match('~\A([A-Za-z][A-Za-z0-9+.-]*)://~', $root, $matches) === 1
            && (DIRECTORY_SEPARATOR !== '\\' || strlen($matches[1]) > 1)
        ) {
            throw new InvalidArgumentException(
                'The storage root must be a filesystem path.',
            );
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            $this->validateWindowsRoot($root);
        }

        $this->validatePathSegment($originalsDirectory);
        $this->validatePathSegment($variantsDirectory);

        if (strcasecmp($originalsDirectory, $variantsDirectory) === 0) {
            throw new InvalidArgumentException(
                'Storage directories must be distinct.',
            );
        }

        $this->root = $this->resolveRoot($root);
    }

    /**
     * Resolve the original images directory.
     */
    public function originalsDirectory(): string
    {
        return $this->underRoot($this->originalsDirectory);
    }

    /**
     * Resolve the variant images directory.
     */
    public function variantsDirectory(): string
    {
        return $this->underRoot($this->variantsDirectory);
    }

    /**
     * Build the original image path before adding its extension.
     *
     * @param string $id The original image ID.
     *
     * @throws InvalidArgumentException If the generated name is invalid.
     */
    public function originalBasePath(string $id): string
    {
        $name = $this->fileNamer->nameOriginal($id);

        $this->validatePathSegment($name);

        return $this->originalsDirectory()
            . DIRECTORY_SEPARATOR . $name;
    }

    /**
     * Resolve the directory that contains all stored variants for an original.
     *
     * @param string $originalId The original image identifier.
     * @return string The directory path, whether or not it exists.
     * @throws InvalidArgumentException If the original ID is invalid.
     */
    public function variantDirectory(string $originalId): string
    {
        $this->validatePathSegment($originalId);

        return $this->variantsDirectory()
            . DIRECTORY_SEPARATOR . $originalId;
    }

    /**
     * Build the variant base path within its original's directory.
     *
     * @param string $originalId The associated original image ID.
     * @param string $variantName The variant name.
     *
     * @throws InvalidArgumentException If a path segment is invalid.
     */
    public function variantBasePath(
        string $originalId,
        string $variantName,
    ): string {
        $name = $this->fileNamer->nameVariant(
            $originalId,
            $variantName,
        );

        $directory = $this->variantDirectory($originalId);
        $this->validatePathSegment($name);

        return $directory . DIRECTORY_SEPARATOR . $name;
    }

    /**
     * Resolve the internal storage lock file path.
     */
    public function lockPath(): string
    {
        return $this->underRoot(self::LOCK_FILENAME);
    }

    /**
     * Build a path directly below the storage root.
     */
    private function underRoot(string $name): string
    {
        $separators = DIRECTORY_SEPARATOR === '\\' ? '/\\' : '/';

        return rtrim($this->root, $separators)
            . DIRECTORY_SEPARATOR . $name;
    }

    /**
     * Require a single portable directory or file name segment.
     *
     * Windows reserved device names are rejected on all platforms
     * to maintain portable storage paths.
     *
     * @throws InvalidArgumentException If the path segment is invalid.
     */
    private function validatePathSegment(string $name): void
    {
        if (
            preg_match('/\A[A-Za-z0-9_-]+\z/', $name) !== 1
            || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])\z/i', $name) === 1
        ) {
            throw new InvalidArgumentException(
                "Invalid storage path segment: $name"
            );
        }
    }

    /**
     * @throws InvalidArgumentException If the Windows storage root is incomplete.
     */
    private function validateWindowsRoot(string $root): void
    {
        if (preg_match('~\A[A-Za-z]:(?![/\\\\])~', $root) === 1) {
            throw new InvalidArgumentException(
                'The storage root must not be relative to a Windows drive.',
            );
        }

        if (preg_match('~\A[/\\\\](?![/\\\\])~', $root) === 1) {
            throw new InvalidArgumentException(
                'The storage root must specify a Windows drive or a network share.',
            );
        }

        if (
            preg_match('~\A[/\\\\]{2}~', $root) === 1
            && preg_match('~\A[/\\\\]{2}[^/\\\\]+[/\\\\][^/\\\\]+~', $root) !== 1
        ) {
            throw new InvalidArgumentException(
                'A Windows UNC storage root must specify a server and a share.',
            );
        }
    }

    /**
     * @throws InvalidArgumentException If the working directory is unavailable.
     */
    private function resolveRoot(string $root): string
    {
        if (Path::isAbsolute($root)) {
            return $root;
        }

        $workingDirectory = getcwd();

        if ($workingDirectory === false) {
            throw new InvalidArgumentException(
                'Cannot resolve a relative storage root without a working directory.',
            );
        }

        return rtrim($workingDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . $root;
    }
}
