<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local\Filesystem;

use ErrorException;
use ImageDock\Core\Attributes\Internal;

/**
 * Executes native PHP operations while preserving runtime diagnostics.
 *
 * @internal
 */
#[Internal]
final class NativeOperation
{
    /**
     * Execute an operation and convert native warnings and notices
     * into exceptions.
     *
     * @template T
     *
     * @param callable(): T $operation The native operation.
     *
     * @return T The operation result.
     *
     * @throws ErrorException If the operation emits a warning or notice.
     */
    public function execute(callable $operation): mixed
    {
        set_error_handler(
            static function (
                int $severity,
                string $message,
                string $file,
                int $line,
            ): never {
                throw new ErrorException(
                    $message,
                    0,
                    $severity,
                    $file,
                    $line,
                );
            },
            E_WARNING | E_NOTICE | E_USER_WARNING,
        );

        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }
}
