<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use Closure;
use ImageDock\Core\DTO\Storage\Naming\DefaultFileNamer;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantRestorationException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Core\Storage\Local\Filesystem\Filesystem;
use ImageDock\Core\Storage\Local\Filesystem\FilesystemInterface;
use ImageDock\Core\Storage\Local\LocalOriginalStorage;
use ImageDock\Core\Storage\Local\LocalVariantStorage;
use ImageDock\Core\Storage\Local\MediaTypeRegistry;
use ImageDock\Core\Storage\Local\StorageLock;
use ImageDock\Core\Storage\Local\StoragePaths;
use ImageDock\Tests\Support\LocalVariantTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Random\RandomException;
use RuntimeException;

/**
 * Tests variant storage lifecycle and deletion recovery.
 */
final class LocalVariantStorageTest extends LocalVariantTestCase
{
    /**
     * @throws RandomException
     * @throws RandomException
     */
    public function testCreatesTombstoneBeforeDeletingImage(): void
    {
        [
            'root' => $root,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $filesystem = new Filesystem();

        $mock = $this->createFilesystemMock($filesystem);

        $mock->expects($this->once())
            ->method('move')
            ->with($referencePath, $tombstonePath)
            ->willReturnCallback($filesystem->move(...));

        $mock->expects($this->exactly(2))
            ->method('delete')
            ->willReturnCallback(
                function (string $path) use (
                    $filesystem,
                    $referencePath,
                    $tombstonePath,
                    $imagePath,
                    $version,
                ): void {
                    if ($path === $imagePath) {
                        $this->assertFileDoesNotExist($referencePath);
                        $this->assertFileExists($tombstonePath);
                        $this->assertSame(
                            $version,
                            file_get_contents($tombstonePath),
                        );
                    } else {
                        $this->assertSame($tombstonePath, $path);
                        $this->assertFileDoesNotExist($imagePath);
                    }

                    $filesystem->delete($path);
                },
            );

        $variants = $this->createVariantStorage($root, $mock);

        $this->assertTrue(
            $variants->delete('abc123', 'thumbnail'),
        );

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileDoesNotExist($imagePath);
        $this->assertFileDoesNotExist($tombstonePath);
    }

    /**
     * @throws RandomException
     */
    public function testPreservesVariantWhenTombstoneCreationFails(): void
    {
        [
            'root' => $root,
            'storage' => $storage,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $filesystem = new Filesystem();

        $mock = $this->createFilesystemMock($filesystem);
        $failure = new RuntimeException('Could not create tombstone.');

        $mock->expects($this->once())
            ->method('move')
            ->with($referencePath, $tombstonePath)
            ->willThrowException($failure);

        $mock->expects($this->never())
            ->method('delete');

        $variants = $this->createVariantStorage($root, $mock);

        try {
            $variants->delete('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertSame($failure, $exception->getPrevious());
        }

        $this->assertFileExists($referencePath);
        $this->assertFileExists($imagePath);
        $this->assertFileDoesNotExist($tombstonePath);

        $this->assertSame(
            $version,
            file_get_contents($referencePath),
        );

        $this->assertEquals(
            $image,
            $storage->findVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRestoresReferenceWhenImageDeletionFails(): void
    {
        [
            'root' => $root,
            'storage' => $storage,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $filesystem = new Filesystem();

        $mock = $this->createFilesystemMock($filesystem);
        $failure = new RuntimeException('Could not delete image.');

        $mock->expects($this->exactly(2))
            ->method('move')
            ->willReturnCallback($filesystem->move(...));

        $mock->expects($this->once())
            ->method('delete')
            ->with($imagePath)
            ->willReturnCallback(
                function () use (
                    $referencePath,
                    $tombstonePath,
                    $failure,
                ): void {
                    $this->assertFileDoesNotExist($referencePath);
                    $this->assertFileExists($tombstonePath);

                    throw $failure;
                },
            );

        $variants = $this->createVariantStorage($root, $mock);

        try {
            $variants->delete('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertSame($failure, $exception->getPrevious());
        }

        $this->assertFileExists($referencePath);
        $this->assertFileExists($imagePath);
        $this->assertFileDoesNotExist($tombstonePath);

        $this->assertSame(
            $version,
            file_get_contents($referencePath),
        );

        $this->assertEquals(
            $image,
            $storage->findVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testPreservesBothFailuresWhenRestorationFails(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $filesystem = new Filesystem();

        $mock = $this->createFilesystemMock($filesystem);

        $deletionFailure = new RuntimeException(
            'Could not delete image.',
        );

        $restorationFailure = new RuntimeException(
            'Could not restore reference.',
        );

        $mock->expects($this->exactly(2))
            ->method('move')
            ->willReturnCallback(
                function (
                    string $source,
                    string $destination,
                ) use (
                    $filesystem,
                    $referencePath,
                    $tombstonePath,
                    $restorationFailure,
                ): void {
                    if ($source === $tombstonePath) {
                        $this->assertSame($referencePath, $destination);

                        throw $restorationFailure;
                    }

                    $this->assertSame($referencePath, $source);
                    $this->assertSame($tombstonePath, $destination);

                    $filesystem->move($source, $destination);
                },
            );

        $mock->expects($this->once())
            ->method('delete')
            ->with($imagePath)
            ->willThrowException($deletionFailure);

        $variants = $this->createVariantStorage($root, $mock);

        try {
            $variants->delete('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $cause = $exception->getPrevious();

            $this->assertInstanceOf(
                VariantRestorationException::class,
                $cause,
            );

            $this->assertSame(
                $deletionFailure,
                $cause->deletionFailure,
            );

            $this->assertSame(
                $restorationFailure,
                $cause->restorationFailure,
            );

            $this->assertSame(
                $deletionFailure,
                $cause->getPrevious(),
            );
        }

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileExists($tombstonePath);
        $this->assertFileExists($imagePath);

        $this->assertSame(
            $version,
            file_get_contents($tombstonePath),
        );

        $this->assertSame(
            $image->bytes,
            file_get_contents($imagePath),
        );

        $reopenedStorage = $this->createStorage($root);

        $this->assertNull(
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );

        $this->assertTrue(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileDoesNotExist($tombstonePath);
        $this->assertFileDoesNotExist($imagePath);

        $this->assertFalse(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testPreservesTombstoneWhenCleanupFails(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $filesystem = new Filesystem();

        $mock = $this->createFilesystemMock($filesystem);
        $failure = new RuntimeException(
            'Could not delete tombstone.',
        );

        $mock->expects($this->once())
            ->method('move')
            ->with($referencePath, $tombstonePath)
            ->willReturnCallback($filesystem->move(...));

        $mock->expects($this->exactly(2))
            ->method('delete')
            ->willReturnCallback(
                function (string $path) use (
                    $filesystem,
                    $imagePath,
                    $tombstonePath,
                    $failure,
                ): void {
                    if ($path === $tombstonePath) {
                        $this->assertFileDoesNotExist($imagePath);

                        throw $failure;
                    }

                    $this->assertSame($imagePath, $path);

                    $filesystem->delete($path);
                },
            );

        $variants = $this->createVariantStorage($root, $mock);

        try {
            $variants->delete('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertSame(
                $failure,
                $exception->getPrevious(),
            );
        }

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileDoesNotExist($imagePath);
        $this->assertFileExists($tombstonePath);

        $this->assertSame(
            $version,
            file_get_contents($tombstonePath),
        );

        $reopenedStorage = $this->createStorage($root);

        $this->assertNull(
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );

        $this->assertTrue(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileDoesNotExist($imagePath);
        $this->assertFileDoesNotExist($tombstonePath);

        $this->assertFalse(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );
    }

    /**
     * Create a filesystem mock that delegates read and inspection
     * operations to the supplied filesystem implementation.
     *
     * Mutation operations can be configured independently by each test.
     *
     * @param FilesystemInterface $filesystem The underlying filesystem.
     *
     * @return FilesystemInterface&MockObject The configured filesystem mock.
     */
    private function createFilesystemMock(
        FilesystemInterface $filesystem,
    ): FilesystemInterface&MockObject {
        $mock = $this->createMock(FilesystemInterface::class);

        $mock->method('read')
            ->willReturnCallback($filesystem->read(...));

        $mock->method('exists')
            ->willReturnCallback($filesystem->exists(...));

        $mock->method('isFile')
            ->willReturnCallback($filesystem->isFile(...));

        $mock->method('isDirectory')
            ->willReturnCallback($filesystem->isDirectory(...));

        $mock->method('isSymbolicLink')
            ->willReturnCallback($filesystem->isSymbolicLink(...));

        $mock->method('listEntries')
            ->willReturnCallback($filesystem->listEntries(...));

        return $mock;
    }

    /**
     * Create variant storage with the supplied filesystem implementation.
     *
     * @param string $root The storage root path.
     * @param FilesystemInterface $filesystem The filesystem implementation.
     *
     * @return LocalVariantStorage The configured variant storage.
     */
    private function createVariantStorage(
        string $root,
        FilesystemInterface $filesystem,
    ): LocalVariantStorage {
        $paths = new StoragePaths(
            $root,
            new DefaultFileNamer(),
            'originals',
            'variants',
        );

        $lock = new StorageLock($paths->lockPath());
        $mediaTypes = new MediaTypeRegistry([
            'image/png' => 'png',
        ]);

        return new LocalVariantStorage(
            $paths,
            $filesystem,
            $lock,
            $mediaTypes,
            new LocalOriginalStorage($paths, $filesystem, $lock, $mediaTypes),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsPublicationWhenRecoveryFails(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));

        $filesystem = new Filesystem();
        $mock = $this->createFilesystemMock($filesystem);

        $failure = new RuntimeException(
            'Could not delete pending variant image.',
        );

        $mock->expects($this->once())
            ->method('delete')
            ->with($imagePath)
            ->willThrowException($failure);

        $mock->expects($this->never())
            ->method('write');

        $variants = $this->createVariantStorage($root, $mock);

        try {
            $variants->store(
                'abc123',
                'thumbnail',
                $image,
                'png',
            );

            $this->fail('Expected a variant write exception.');
        } catch (VariantWriteException $exception) {
            $this->assertSame(
                $failure,
                $exception->getPrevious(),
            );
        }

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileExists($tombstonePath);
        $this->assertFileExists($imagePath);

        $this->assertSame(
            $version,
            file_get_contents($tombstonePath),
        );

        $this->assertSame(
            $image->bytes,
            file_get_contents($imagePath),
        );

        $reopenedStorage = $this->createStorage($root);

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );

        $this->assertNull(
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsPublicationWhenTombstoneCleanupFails(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));
        $this->assertTrue(unlink($imagePath));

        $filesystem = new Filesystem();
        $mock = $this->createFilesystemMock($filesystem);

        $failure = new RuntimeException(
            'Could not delete pending tombstone.',
        );

        $mock->expects($this->once())
            ->method('delete')
            ->with($tombstonePath)
            ->willThrowException($failure);

        $mock->expects($this->never())
            ->method('write');

        $variants = $this->createVariantStorage($root, $mock);

        try {
            $variants->store(
                'abc123',
                'thumbnail',
                $image,
                'png',
            );

            $this->fail('Expected a variant write exception.');
        } catch (VariantWriteException $exception) {
            $this->assertSame(
                $failure,
                $exception->getPrevious(),
            );
        }

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileDoesNotExist($imagePath);
        $this->assertFileExists($tombstonePath);

        $this->assertSame(
            $version,
            file_get_contents($tombstonePath),
        );

        $reopenedStorage = $this->createStorage($root);

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );

        $this->assertNull(
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @param Closure(LocalVariantStorage): void $operation
     * @param class-string<RuntimeException> $expectedException
     * @throws RandomException
     */
    #[DataProvider('variantOperationsAndDirectoryLevels')]
    public function testRejectsSymbolicLinkInVariantStorageDirectories(
        bool $linkAtOriginalDirectory,
        Closure $operation,
        string $expectedException,
    ): void {
        $root = $this->newStorageRootPath();
        $variantsDirectory = $this->path($root, 'variants');
        $linkedDirectory = $linkAtOriginalDirectory
            ? $this->path($variantsDirectory, 'abc123')
            : $variantsDirectory;

        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->method('isSymbolicLink')->willReturnCallback(
            static fn (string $path): bool => $path === $linkedDirectory,
        );
        $filesystem->expects($this->never())->method('exists');

        $storage = $this->createVariantStorage($root, $filesystem);

        try {
            $operation($storage);
            $this->fail('Expected the storage operation to reject the symbolic link.');
        } catch (RuntimeException $exception) {
            $this->assertInstanceOf($expectedException, $exception);

            if ($expectedException !== FilesystemException::class) {
                $this->assertInstanceOf(
                    FilesystemException::class,
                    $exception->getPrevious(),
                );
            }
        }
    }

    /**
     * @return iterable<string, array{
     *     bool,
     *     Closure(LocalVariantStorage): void,
     *     class-string<RuntimeException>
     * }>
     */
    public static function variantOperationsAndDirectoryLevels(): iterable
    {
        $operations = [
            'find' => [
                static function (LocalVariantStorage $storage): void {
                    $storage->find('abc123', 'thumbnail');
                },
                VariantReadException::class,
            ],
            'store' => [
                static function (LocalVariantStorage $storage): void {
                    $storage->store(
                        'abc123',
                        'thumbnail',
                        new StoredImage('variant bytes', 'image/png'),
                        'png',
                    );
                },
                VariantWriteException::class,
            ],
            'listNames' => [
                static function (LocalVariantStorage $storage): void {
                    $storage->listNames('abc123');
                },
                VariantReadException::class,
            ],
            'delete' => [
                static function (LocalVariantStorage $storage): void {
                    $storage->delete('abc123', 'thumbnail');
                },
                VariantDeletionException::class,
            ],
            'deleteAll' => [
                static function (LocalVariantStorage $storage): void {
                    $storage->deleteAll('abc123');
                },
                FilesystemException::class,
            ],
        ];

        foreach ($operations as $name => [$operation, $exception]) {
            yield "$name with linked variants directory" => [false, $operation, $exception];
            yield "$name with linked original directory" => [true, $operation, $exception];
        }
    }
}
