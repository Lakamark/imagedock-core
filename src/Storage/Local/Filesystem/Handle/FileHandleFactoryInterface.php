<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem\Handle;

use ImageDock\Core\Attributes\Internal;

/**
 * Defines the factory contract for wrapping opened file resources.
 *
 * @internal
 */
#[Internal]
interface FileHandleFactoryInterface
{
    /**
     * Create a file handle from an opened stream resource.
     *
     * Ownership of the resource is transferred to the returned
     * file handle upon successful creation.
     *
     * @param resource $resource The opened stream resource.
     *
     * @return FileHandleInterface The created file handle.
     */
    public function create(mixed $resource): FileHandleInterface;
}
