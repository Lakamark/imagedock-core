<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem\Handle;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Storage\FilesystemException;

/**
 * Defines operations on an opened file handle.
 *
 * @internal
 */
#[Internal]
interface FileHandleInterface
{
    /**
     * Write the complete contents to the file.
     *
     * @param string $bytes The binary contents.
     *
     * @throws FilesystemException If the contents cannot be written completely.
     */
    public function write(string $bytes): void;

    /**
     * Flush buffered data to the underlying stream.
     *
     * @throws FilesystemException If the stream cannot be flushed.
     */
    public function flush(): void;

    /**
     * Close the underlying file resource.
     *
     * @throws FilesystemException If the resource cannot be closed.
     */
    public function close(): void;
}
