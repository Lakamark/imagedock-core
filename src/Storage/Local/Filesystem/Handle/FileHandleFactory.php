<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem\Handle;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Storage\Local\Filesystem\NativeOperation;

/**
 * Creates file handles from opened native stream resources.
 *
 * @internal
 */
#[Internal]
final readonly class FileHandleFactory implements FileHandleFactoryInterface
{
    /**
     * @param NativeOperation $nativeOperation The native operation executor.
     */
    public function __construct(
        private NativeOperation $nativeOperation = new NativeOperation(),
    ) {
    }

    /**
     * @inheritDoc
     */
    public function create(mixed $resource): FileHandleInterface
    {
        return new FileHandle(
            $resource,
            $this->nativeOperation,
        );
    }
}
