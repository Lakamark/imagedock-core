<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local\Filesystem;

use ErrorException;
use ImageDock\Core\Storage\Local\Filesystem\NativeOperation;
use ImageDock\Tests\Support\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\RandomException;
use RuntimeException;
use stdClass;

final class NativeOperationTest extends BaseTestCase
{
    /**
     * @throws ErrorException
     */
    public function testPreservesObjectIdentity(): void
    {
        $operation = new NativeOperation();
        $object = new stdClass();

        $result = $operation->execute(
            static fn (): stdClass => $object,
        );

        $this->assertSame($object, $result);
    }

    /**
     * @throws ErrorException
     */
    public function testPreservesThrownException(): void
    {
        $operation = new NativeOperation();
        $failure = new RuntimeException('Operation failed.');

        $this->expectExceptionObject($failure);

        $operation->execute(
            static function () use ($failure): never {
                throw $failure;
            },
        );
    }

    /**
     * @throws ErrorException
     */
    public function testRestoresErrorHandlerAfterSuccess(): void
    {
        $operation = new NativeOperation();
        $handler = static fn (): bool => true;

        set_error_handler($handler);

        try {
            $operation->execute(
                static fn (): string => 'success',
            );

            $this->assertCurrentErrorHandler($handler);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @throws RandomException
     */
    public function testRestoresErrorHandlerAfterFailure(): void
    {
        $operation = new NativeOperation();
        $handler = static fn (): bool => true;
        $path = $this->newStorageRootPath();

        set_error_handler($handler);

        try {
            try {
                $operation->execute(
                    static fn () => fopen($path, 'rb'),
                );

                $this->fail('Expected a native warning.');
            } catch (ErrorException $exception) {
                $this->assertSame(
                    E_WARNING,
                    $exception->getSeverity(),
                );
            }

            $this->assertCurrentErrorHandler($handler);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @throws ErrorException
     */
    public function testRestoresErrorHandlersAfterNestedOperations(): void
    {
        $outer = new NativeOperation();
        $inner = new NativeOperation();
        $handler = static fn (): bool => true;

        /**
         * @throws ErrorException
         */
        $callback = function () use ($inner): string {
            $outerHandler = set_error_handler(
                static fn (): bool => true,
            );

            restore_error_handler();

            $this->assertNotNull($outerHandler);

            $result = $inner->execute(
                static fn (): string => 'nested result',
            );

            $this->assertCurrentErrorHandler($outerHandler);

            return $result;
        };

        set_error_handler($handler);

        try {
            $result = $outer->execute($callback);

            $this->assertSame('nested result', $result);
            $this->assertCurrentErrorHandler($handler);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @throws RandomException
     */
    #[DataProvider('nativeDiagnosticProvider')]
    public function testConvertsNativeDiagnostic(
        string $scenario,
        int $severity,
    ): void {
        $operation = new NativeOperation();
        $path = $this->newStorageRootPath();

        try {
            $operation->execute(
                function () use ($scenario, $path): void {
                    if ($scenario === 'warning') {
                        fopen($path, 'rb');

                        return;
                    }

                    $this->assertSame(
                        8,
                        file_put_contents($path, 'original'),
                    );

                    $resource = fopen($path, 'rb');

                    $this->assertIsResource($resource);

                    try {
                        fwrite($resource, 'replacement');
                    } finally {
                        fclose($resource);
                    }
                },
            );

            $this->fail('Expected a native diagnostic.');
        } catch (ErrorException $exception) {
            $this->assertSame(
                $severity,
                $exception->getSeverity(),
            );

            $this->assertNotSame('', $exception->getMessage());
            $this->assertSame(__FILE__, $exception->getFile());
            $this->assertGreaterThan(0, $exception->getLine());
        }
    }

    /**
     * @throws ErrorException
     */
    #[DataProvider('operationResultProvider')]
    public function testPreservesOperationResult(mixed $value): void
    {
        $operation = new NativeOperation();

        $this->assertSame(
            $value,
            $operation->execute(
                static fn (): mixed => $value,
            ),
        );
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function operationResultProvider(): array
    {
        return [
            'string' => ['ImageDock'],
            'empty string' => [''],
            'integer' => [42],
            'zero' => [0],
            'true' => [true],
            'false' => [false],
            'null' => [null],
            'array' => [['image', 'variant']],
        ];
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function nativeDiagnosticProvider(): array
    {
        return [
            'warning' => ['warning', E_WARNING],
            'notice' => ['notice', E_NOTICE],
        ];
    }

    /**
     * Assert that the expected PHP error handler is active.
     *
     * @param callable(): bool $expected The expected error handler.
     */
    private function assertCurrentErrorHandler(callable $expected): void
    {
        $current = set_error_handler($expected);

        try {
            $this->assertSame($expected, $current);
        } finally {
            restore_error_handler();
        }
    }
}
