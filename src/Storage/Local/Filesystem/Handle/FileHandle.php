<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem\Handle;

use ErrorException;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Storage\Local\Filesystem\NativeOperation;

/**
 * Encapsulates a native PHP file handle.
 *
 * @internal
 */
#[Internal]
final class FileHandle implements FileHandleInterface
{
    private bool $closed = false;

    /**
     * @param resource $handle The opened file handle.
     * @param NativeOperation $nativeOperation The native operation executor.
     */
    public function __construct(
        private readonly mixed $handle,
        private readonly NativeOperation $nativeOperation = new NativeOperation(),
    ) {
    }

    /**
     * Write the complete contents to the file.
     *
     * @param string $bytes The binary contents.
     *
     * @throws FilesystemException If the contents cannot be written completely.
     */
    public function write(string $bytes): void
    {
        try {
            if ($this->closed || !is_resource($this->handle)) {
                throw new FilesystemException(
                    'Cannot write to a closed file handle.',
                );
            }

            $written = $this->nativeOperation->execute(
                fn (): int|false => fwrite($this->handle, $bytes),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                'Could not write the complete file contents.',
                previous: $exception,
            );
        }

        if ($written !== strlen($bytes)) {
            throw new FilesystemException(
                'Could not write the complete file contents.',
            );
        }
    }

    /**
     * Flush buffered data to the underlying stream.
     *
     * @throws FilesystemException If the stream cannot be flushed.
     */
    public function flush(): void
    {
        try {
            if ($this->closed || !is_resource($this->handle)) {
                throw new FilesystemException(
                    'Cannot write to a closed file handle.',
                );
            }

            $flushed = $this->nativeOperation->execute(
                fn (): bool => fflush($this->handle),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                'Could not flush the file contents.',
                previous: $exception,
            );
        }

        if (!$flushed) {
            throw new FilesystemException(
                'Cannot write to a closed file handle.',
            );
        }
    }

    /**
     * Close the underlying file resource.
     *
     * @throws FilesystemException If the resource cannot be closed.
     */
    public function close(): void
    {
        if ($this->closed) {
            return;
        }

        if (!is_resource($this->handle)) {
            return;
        }

        try {
            $closed = $this->nativeOperation->execute(
                fn (): bool => fclose($this->handle),
            );
        } catch (ErrorException $exception) {
            throw new FilesystemException(
                'Could not close the file handle.',
                previous: $exception,
            );
        }

        if (!$closed) {
            throw new FilesystemException(
                'Could not close the file handle.',
            );
        }

        $this->closed = true;
    }
}
