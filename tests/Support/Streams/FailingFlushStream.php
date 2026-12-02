<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support\Streams;

/**
 * Stream wrapper that simulates flush failures.
 *
 * @phpcs:disable PSR1.Methods.CamelCapsMethodName
 */
final class FailingFlushStream
{
    public mixed $context;

    public static bool $emitWarning = false;

    public function stream_open(
        string $path,
        string $mode,
        int $options,
        ?string &$openedPath,
    ): bool {
        return true;
    }

    public function stream_flush(): bool
    {
        if (self::$emitWarning) {
            trigger_error(
                'Simulated flush failure.',
                E_USER_WARNING,
            );
        }

        return false;
    }

    public function stream_write(string $data): int
    {
        return strlen($data);
    }

    /**
     * @return array<string, int>
     */
    public function stream_stat(): array
    {
        return [];
    }
}
