<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Exception;

use ImageDock\Core\Exception\Original\OriginalAlreadyExistsException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Original\OriginalWriteException;
use ImageDock\Core\Exception\Storage\StorageDeletionException;
use ImageDock\Core\Exception\Storage\StorageException;
use ImageDock\Core\Exception\Storage\StorageReadException;
use ImageDock\Core\Exception\Storage\StorageWriteException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StorageExceptionTest extends TestCase
{
    #[DataProvider('storageExceptionProvider')]
    public function testStorageExceptionHierarchy(
        string $exceptionClass,
        string $parentClass,
    ): void {
        $this->assertTrue(
            is_subclass_of($exceptionClass, $parentClass),
            sprintf(
                '%s must extend %s.',
                $exceptionClass,
                $parentClass,
            ),
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function storageExceptionProvider(): array
    {
        return [
            'storage exception' => [
                StorageException::class,
                RuntimeException::class,
            ],
            'storage read' => [
                StorageReadException::class,
                StorageException::class,
            ],
            'storage write' => [
                StorageWriteException::class,
                StorageException::class,
            ],
            'storage deletion' => [
                StorageDeletionException::class,
                StorageException::class,
            ],
            'original read' => [
                OriginalReadException::class,
                StorageReadException::class,
            ],
            'variant read' => [
                VariantReadException::class,
                StorageReadException::class,
            ],
            'original write' => [
                OriginalWriteException::class,
                StorageWriteException::class,
            ],
            'variant write' => [
                VariantWriteException::class,
                StorageWriteException::class,
            ],
            'original already exists' => [
                OriginalAlreadyExistsException::class,
                StorageWriteException::class,
            ],
            'original deletion' => [
                OriginalDeletionException::class,
                StorageDeletionException::class,
            ],
            'variant deletion' => [
                VariantDeletionException::class,
                StorageDeletionException::class,
            ],
        ];
    }
}
