<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Core\DTO\Storage\Naming\DefaultFileNamer;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Original\OriginalAlreadyExistsException;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Storage\Local\Filesystem\FilesystemInterface;
use ImageDock\Core\Storage\Local\LocalOriginalStorage;
use ImageDock\Core\Storage\Local\MediaTypeRegistry;
use ImageDock\Core\Storage\Local\StorageLock;
use ImageDock\Core\Storage\Local\StoragePaths;
use ImageDock\Tests\Support\StorageTestCase;
use Random\RandomException;

final class LocalOriginalStorageTest extends StorageTestCase
{
    /**
     * @throws RandomException
     */
    public function testFindMissingOriginal(): void
    {
        $storage = $this->createStorage();

        $this->assertNull($storage->findOriginal('missing'));
    }

    /**
     * @throws RandomException
     */
    public function testStoresOriginalPngUnderItsRecordId(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $image = $this->createStoredImage();

        $storage->storeOriginal('abc123', $image);

        $expectedPath = $this->path($root, 'originals', 'abc123.png');

        $this->assertFileExists($expectedPath);
        $this->assertSame(
            $image->bytes,
            file_get_contents($expectedPath),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsDuplicateOriginalIdAcrossMediaTypes(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $original = new StoredImage('original bytes', 'image/png');
        $replacement = new StoredImage('replacement bytes', 'image/jpeg');

        $storage->storeOriginal('abc123', $original);

        try {
            $storage->storeOriginal('abc123', $replacement);
            $this->fail('The storage accepted a duplicate original ID.');
        } catch (OriginalAlreadyExistsException $exception) {
            $this->assertSame('abc123', $exception->originalId);
        }

        $stored = $this->createStorage($root)->findOriginal('abc123');

        $this->assertNotNull($stored);
        $this->assertSame($original->bytes, $stored->bytes);
        $this->assertSame('image/png', $stored->mediaType);
        $this->assertFileDoesNotExist($this->path($root, 'originals', 'abc123.jpeg'));
    }

    /**
     * @throws RandomException
     */
    public function testRejectsSymbolicLinkAtOriginalsDirectoryBeforeCreatingIt(): void
    {
        $paths = new StoragePaths(
            root: $this->newStorageRootPath(),
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects($this->once())
            ->method('isSymbolicLink')
            ->with($paths->originalsDirectory())
            ->willReturn(true);
        $filesystem->expects($this->never())->method('ensureDirectory');

        $storage = new LocalOriginalStorage(
            paths: $paths,
            filesystem: $filesystem,
            lock: new StorageLock($paths->lockPath()),
            mediaTypes: new MediaTypeRegistry(['image/png' => 'png']),
        );

        $this->expectException(FilesystemException::class);

        $storage->store('abc123', new StoredImage('original bytes', 'image/png'), 'png');
    }

    /**
     * @throws RandomException
     */
    public function testRejectsSymbolicLinkAtOriginalsDirectoryBeforeLookingUpFile(): void
    {
        $paths = new StoragePaths(
            root: $this->newStorageRootPath(),
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects($this->once())
            ->method('isSymbolicLink')
            ->with($paths->originalsDirectory())
            ->willReturn(true);
        $filesystem->expects($this->never())->method('exists');

        $storage = new LocalOriginalStorage(
            paths: $paths,
            filesystem: $filesystem,
            lock: new StorageLock($paths->lockPath()),
            mediaTypes: new MediaTypeRegistry(['image/png' => 'png']),
        );

        $this->expectException(FilesystemException::class);

        $storage->find('abc123');
    }

    /**
     * @throws RandomException
     */
    public function testRejectsSymbolicLinkAtOriginalsDirectoryBeforeListingIds(): void
    {
        $paths = new StoragePaths(
            root: $this->newStorageRootPath(),
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects($this->once())
            ->method('isSymbolicLink')
            ->with($paths->originalsDirectory())
            ->willReturn(true);
        $filesystem->expects($this->never())->method('exists');

        $storage = new LocalOriginalStorage(
            paths: $paths,
            filesystem: $filesystem,
            lock: new StorageLock($paths->lockPath()),
            mediaTypes: new MediaTypeRegistry(['image/png' => 'png']),
        );

        $this->expectException(FilesystemException::class);

        $storage->listIds();
    }

    /**
     * @throws RandomException
     */
    public function testRejectsSymbolicLinkAtOriginalsDirectoryBeforeDeleting(): void
    {
        $paths = new StoragePaths(
            root: $this->newStorageRootPath(),
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects($this->once())
            ->method('isSymbolicLink')
            ->with($paths->originalsDirectory())
            ->willReturn(true);
        $filesystem->expects($this->never())->method('exists');

        $storage = new LocalOriginalStorage(
            paths: $paths,
            filesystem: $filesystem,
            lock: new StorageLock($paths->lockPath()),
            mediaTypes: new MediaTypeRegistry(['image/png' => 'png']),
        );

        $this->expectException(FilesystemException::class);

        $storage->delete(
            'abc123',
            function (string $id): void {
                $this->fail("Unexpected variant deletion for '$id'.");
            },
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsSymbolicLinkAtOriginalsDirectoryBeforeCheckingVariantAvailability(): void
    {
        $paths = new StoragePaths(
            root: $this->newStorageRootPath(),
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $filesystem = $this->createMock(FilesystemInterface::class);
        $filesystem->expects($this->once())
            ->method('isSymbolicLink')
            ->with($paths->originalsDirectory())
            ->willReturn(true);
        $filesystem->expects($this->never())->method('exists');

        $storage = new LocalOriginalStorage(
            paths: $paths,
            filesystem: $filesystem,
            lock: new StorageLock($paths->lockPath()),
            mediaTypes: new MediaTypeRegistry(['image/png' => 'png']),
        );

        $this->expectException(FilesystemException::class);

        $storage->isAvailableForVariant('abc123');
    }
}
