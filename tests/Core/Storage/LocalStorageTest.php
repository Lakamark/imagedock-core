<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Original\OriginalAlreadyExistsException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Original\OriginalWriteException;
use ImageDock\Core\Exception\Storage\UnsupportedMediaTypeException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Storage\LocalStorage;
use ImageDock\Tests\Support\StorageTestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\RandomException;
use RuntimeException;

final class LocalStorageTest extends StorageTestCase
{
    /**
     * @throws RandomException
     */
    public function testStoresOriginalWithCustomConfiguration(): void
    {
        $root = $this->newStorageRootPath();
        $extensions = ['image/jpeg' => 'jpg'];
        $image = new StoredImage('jpeg bytes', 'image/jpeg');

        $storage = new LocalStorage(
            root: $root,
            extensionsByMediaType: $extensions,
            originalsDirectory: 'uploads',
        );

        $storage->storeOriginal('abc123', $image);

        $expectedPath = $root . '/uploads/abc123.jpg';

        $this->assertFileExists($expectedPath);
        $this->assertSame(
            $image->bytes,
            file_get_contents($expectedPath),
        );

        $reader = new LocalStorage(
            root: $root,
            extensionsByMediaType: $extensions,
            originalsDirectory: 'uploads',
        );

        $stored = $reader->findOriginal('abc123');

        $this->assertNotNull($stored);
        $this->assertSame($image->bytes, $stored->bytes);
        $this->assertSame('image/jpeg', $stored->mediaType);
    }

    /**
     * @throws RandomException
     */
    public function testRejectsUnsupportedMediaType(): void
    {
        $root = $this->newStorageRootPath();
        $storage = new LocalStorage($root);

        $this->assertFalse($storage->supportsMediaType('image/gif'));

        try {
            $storage->storeOriginal(
                'abc123',
                new StoredImage('gif bytes', 'image/gif'),
            );

            $this->fail('The storage accepted an unsupported media type.');
        } catch (UnsupportedMediaTypeException $exception) {
            $this->assertSame('image/gif', $exception->mediaType);
            $this->assertSame(
                "This storage does not support the media type 'image/gif'.",
                $exception->getMessage(),
            );
        }

        $this->assertDirectoryDoesNotExist($root);
    }

    /**
     * @throws RandomException
     */
    public function testDeletesOriginalWithoutVariants(): void
    {
        $storage = $this->createStorage();
        $id = 'abc123';

        $storage->storeOriginal($id, $this->createStoredImage());

        $this->assertTrue($storage->deleteOriginal($id));
        $this->assertNull($storage->findOriginal($id));
        $this->assertFalse($storage->deleteOriginal($id));
    }

    /**
     * @throws RandomException
     */
    public function testDeletesOriginalWithVariants(): void
    {
        $id = 'abc123';
        $storage = $this->createStorageWithVariants(
            ['thumbnail', 'preview'],
            $id,
        );

        $this->assertTrue($storage->deleteOriginal($id));
        $this->assertNull($storage->findOriginal($id));
        $this->assertNull($storage->findVariant($id, 'thumbnail'));
        $this->assertNull($storage->findVariant($id, 'preview'));
    }

    /**
     * @throws RandomException
     */
    public function testResumesOriginalDeletion(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $id = 'abc123';
        $image = $this->createStoredImage();

        $storage->storeOriginal($id, $image);
        $storage->storeVariant($id, 'thumbnail', $image);

        $originalPath = $this->path($root, 'originals', "$id.png");
        $pendingPath = $originalPath . '.deleting';

        $this->assertTrue(rename($originalPath, $pendingPath));

        $reopenedStorage = $this->createStorage($root);

        $this->assertTrue($reopenedStorage->deleteOriginal($id));
        $this->assertNull($reopenedStorage->findVariant($id, 'thumbnail'));
        $this->assertFileDoesNotExist($pendingPath);
        $this->assertFalse($reopenedStorage->deleteOriginal($id));
    }

    /**
     * @throws RandomException
     */
    public function testRejectsVariantAfterOriginalDeletion(): void
    {
        $storage = $this->createStorage();
        $id = 'abc123';
        $image = $this->createStoredImage();

        $storage->storeOriginal($id, $image);
        $this->assertTrue($storage->deleteOriginal($id));

        $this->expectException(VariantWriteException::class);

        $storage->storeVariant($id, 'thumbnail', $image);
    }

    /**
     * @throws RandomException
     */
    public function testRejectsOriginalReplacementDuringDeletion(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $id = 'abc123';

        $storage->storeOriginal($id, $this->createStoredImage());

        $originalPath = $this->path($root, 'originals', "$id.png");
        $this->assertTrue(rename($originalPath, $originalPath . '.deleting'));

        $this->expectException(OriginalAlreadyExistsException::class);

        $storage->storeOriginal($id, new StoredImage('jpeg bytes', 'image/jpeg'));
    }

    /**
     * @throws RandomException
     */
    public function testReportsIncompleteOriginalDeletion(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $id = 'abc123';
        $image = $this->createStoredImage();

        $storage->storeOriginal($id, $image);
        $storage->storeVariant($id, 'thumbnail', $image);

        $obstacle = $this->path($root, 'variants', $id, 'unexpected');
        $pendingPath = $this->path($root, 'originals', "$id.png.deleting");

        $this->assertTrue(mkdir($obstacle));

        try {
            $storage->deleteOriginal($id);
            $this->fail('Expected original deletion to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame(OriginalDeletionException::class, $exception::class);
            $this->assertInstanceOf(RuntimeException::class, $exception->getPrevious());
        }

        $this->assertFileExists($pendingPath);
        $this->assertTrue(rmdir($obstacle));
        $this->assertTrue($storage->deleteOriginal($id));
        $this->assertFileDoesNotExist($pendingPath);
    }

    /**
     * @throws RandomException
     */
    public function testListsStoredOriginalIdsInLexicalOrder(): void
    {
        $storage = $this->createStorage();
        $image = $this->createStoredImage();

        $storage->storeOriginal('2', $image);
        $storage->storeOriginal('10', $image);

        $this->assertSame(['10', '2'], $storage->listOriginals());
    }

    /**
     * @throws RandomException
     */
    public function testListsOnlyPublishedOriginals(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $this->assertSame([], $storage->listOriginals());
        $this->assertDirectoryDoesNotExist($root);

        $image = $this->createStoredImage();
        $storage->storeOriginal('visible', $image);
        $storage->storeOriginal('pending', $image);

        $originalPath = $this->path($root, 'originals', 'pending.png');
        $pendingPath = $originalPath . '.deleting';

        $this->assertTrue(rename($originalPath, $pendingPath));

        $this->assertSame(['visible'], $storage->listOriginals());
        $this->assertFileExists($pendingPath);
    }

    /**
     * @throws RandomException
     */
    public function testListsStoredVariantNamesInLexicalOrder(): void
    {
        $id = 'abc123';
        $storage = $this->createStorageWithVariants(['2', '10', 'legacy-thumbnail'], $id);

        $this->assertSame(
            ['10', '2', 'legacy-thumbnail'],
            $storage->listVariants($id),
        );
    }

    /**
     * @throws RandomException
     */
    public function testExcludesVariantsPendingDeletion(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $id = 'abc123';
        $image = $this->createStoredImage();

        $storage->storeOriginal($id, $image);
        $storage->storeVariant($id, 'preview', $image);
        $storage->storeVariant($id, 'thumbnail', $image);

        $thumbnail = $this->path($root, 'variants', $id, 'thumbnail');
        $this->assertTrue(rename($thumbnail . '.current', $thumbnail . '.deleting'));
        $this->assertSame(['preview'], $storage->listVariants($id));

        $original = $this->path($root, 'originals', "$id.png");
        $this->assertTrue(rename($original, $original . '.deleting'));
        $this->assertSame([], $storage->listVariants($id));
        $this->assertFileExists($this->path($root, 'variants', $id, 'preview.current'));
    }

    /**
     * @throws RandomException
     */
    public function testReportsInvalidOriginalFileAsReadFailure(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $path = $this->path($root, 'originals', 'abc123.png');

        $this->assertTrue(mkdir($path, 0700, true));

        $this->expectException(OriginalReadException::class);

        $storage->findOriginal('abc123');
    }

    /**
     * @throws RandomException
     */
    public function testReportsOriginalWriteFailure(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $this->assertTrue(mkdir($root, 0700, true));

        $path = $this->path($root, 'originals');

        $this->assertSame(7, file_put_contents($path, 'blocked'));

        try {
            $storage->storeOriginal(
                'abc123',
                $this->createStoredImage(),
            );

            $this->fail('Expected original storage to fail.');
        } catch (OriginalWriteException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );
        }
    }

    /**
     * @throws RandomException
     */
    public function testReportsInvalidVariantReferenceAsReadFailure(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $id = 'abc123';

        $storage->storeOriginal($id, $this->createStoredImage());

        $path = $this->path(
            $root,
            'variants',
            $id,
            'thumbnail.current',
        );

        $this->assertTrue(mkdir($path, 0700, true));

        try {
            $storage->findVariant($id, 'thumbnail');

            $this->fail('Expected variant reading to fail.');
        } catch (VariantReadException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );
        }
    }

    /**
     * @throws RandomException
     */
    public function testKeepsRelativeStorageRootWhenWorkingDirectoryChanges(): void
    {
        $initialDirectory = getcwd();
        $this->assertIsString($initialDirectory);

        $firstDirectory = $this->newStorageRootPath();
        $secondDirectory = $this->newStorageRootPath();
        $this->assertTrue(mkdir($firstDirectory));
        $this->assertTrue(mkdir($secondDirectory));

        $image = $this->createStoredImage();

        try {
            $this->assertTrue(chdir($firstDirectory));

            $storage = new LocalStorage('.imagedock');
            $storage->storeOriginal('abc123', $image);
            $this->assertFileExists(
                $this->path($firstDirectory, '.imagedock', 'originals', 'abc123.png'),
            );

            $this->assertTrue(chdir($secondDirectory));

            $stored = $storage->findOriginal('abc123');

            $this->assertNotNull($stored);
            $this->assertSame($image->bytes, $stored->bytes);
        } finally {
            $this->assertTrue(chdir($initialDirectory));
        }
    }

    public function testRejectsWindowsDriveRelativeStorageRoot(): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            $this->markTestSkipped('Windows drive-relative paths require Windows.');
        }

        $this->expectException(InvalidArgumentException::class);

        new LocalStorage('C:images');
    }

    /**
     * @throws RandomException
     */
    public function testAcceptsColonInRelativeStorageRootOnLinux(): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $this->markTestSkipped('This test covers Linux path semantics.');
        }

        $initialDirectory = getcwd();
        $this->assertIsString($initialDirectory);

        $workingDirectory = $this->newStorageRootPath();
        $this->assertTrue(mkdir($workingDirectory));

        try {
            $this->assertTrue(chdir($workingDirectory));

            $storage = new LocalStorage('C:images');
            $storage->storeOriginal('abc123', $this->createStoredImage());

            $this->assertFileExists(
                $this->path($workingDirectory, 'C:images', 'originals', 'abc123.png'),
            );
        } finally {
            $this->assertTrue(chdir($initialDirectory));
        }
    }

    public function testRejectsWindowsStorageRootWithoutDrive(): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            $this->markTestSkipped('This test covers Windows path semantics.');
        }

        $this->expectException(InvalidArgumentException::class);

        new LocalStorage('\images');
    }

    /**
     * @throws RandomException
     */
    public function testStoresOriginalThroughConfiguredRootSymlinkOnLinux(): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $this->markTestSkipped('This test covers Linux symbolic links.');
        }

        $target = $this->newStorageRootPath();
        $root = $this->newStorageRootPath();

        $this->assertTrue(mkdir($target));
        $this->assertTrue(symlink($target, $root));

        $storage = new LocalStorage($root);
        $storage->storeOriginal('abc123', $this->createStoredImage());

        $this->assertFileExists(
            $this->path($target, 'originals', 'abc123.png'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testReportsFileAtOriginalsDirectoryAsReadFailure(): void
    {
        $root = $this->newStorageRootPath();
        $this->assertTrue(mkdir($root));
        $this->assertNotFalse(
            file_put_contents($this->path($root, 'originals'), 'placeholder'),
        );

        $storage = new LocalStorage($root);

        $this->expectException(OriginalReadException::class);

        $storage->findOriginal('abc123');
    }

    /**
     * @throws RandomException
     */
    #[DataProvider('invalidVariantDirectoryLevels')]
    public function testReportsFileAtVariantDirectoryAsReadFailure(
        bool $fileAtOriginalDirectory,
    ): void {
        $root = $this->newStorageRootPath();
        $storage = new LocalStorage($root);
        $storage->storeOriginal('abc123', $this->createStoredImage());

        $variantsDirectory = $this->path($root, 'variants');
        $file = $variantsDirectory;

        if ($fileAtOriginalDirectory) {
            $this->assertTrue(mkdir($variantsDirectory));
            $file = $this->path($variantsDirectory, 'abc123');
        }

        $this->assertNotFalse(file_put_contents($file, 'placeholder'));

        $this->expectException(VariantReadException::class);

        $storage->findVariant('abc123', 'thumbnail');
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function invalidVariantDirectoryLevels(): array
    {
        return [
            'variants directory' => [false],
            'original-specific directory' => [true],
        ];
    }
}
