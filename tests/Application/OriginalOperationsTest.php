<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Event\EventPublisher;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Operations\OriginalOperations;
use ImageDock\Core\Storage\LocalStorage;
use ImageDock\Tests\Support\Application\ApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\EventDispatcher\EventDispatcherInterface;
use Random\RandomException;
use RuntimeException;
use Symfony\Component\Mime\MimeTypes;

final class OriginalOperationsTest extends ApplicationTestCase
{
    /**
     * @throws RandomException
     */
    public function testStoresAndReadsOriginalUsingConfiguredLocalStorage(): void
    {
        $config = $this->createApplicationConfig(
            originalsDirectory: 'uploads',
        );

        $app = ImageDockApplication::fromConfig($config);
        $id = $app->storeOriginalFromFile($this->imageFixturePath());

        $reader = ImageDockApplication::fromConfig($config);
        $original = $reader->getOriginal($id);

        $this->assertNotNull($original);
        $this->assertSame($this->readImageFixture(), $original->bytes);
        $this->assertSame('image/png', $original->mediaType);

        $this->assertFileExists(
            $this->path(
                $config->storageRoot,
                'uploads',
                $id . '.png',
            ),
        );
    }

    public function testStoresOriginalBasedOnContentsWhenFileExtensionDiffers(): void
    {
        $storage = new LocalStorage($this->newStorageRootPath());
        $app = ImageDockApplication::withStorage($storage);
        $sourceDirectory = $this->newStorageRootPath();
        $this->assertTrue(mkdir($sourceDirectory));
        $sourcePath = $this->path($sourceDirectory, 'original.jpg');
        $this->assertTrue(copy($this->imageFixturePath(), $sourcePath));

        $id = $app->storeOriginalFromFile($sourcePath);
        $original = $app->getOriginal($id);

        $this->assertNotNull($original);
        $this->assertSame('image/png', $original->mediaType);
        $this->assertSame($this->readImageFixture(), $original->bytes);
    }

    public function testRejectsOriginalWhenFileTypeAndHeaderDisagree(): void
    {
        if (!(new MimeTypes())->isGuesserSupported()) {
            $this->markTestSkipped('No Symfony MIME guesser is available.');
        }

        $sourcePath = $this->newStorageRootPath();
        $this->assertNotFalse(file_put_contents($sourcePath, "A plain text file.\n"));

        $storage = $this->createMock(StorageInterface::class);
        $storage->expects($this->never())->method('storeOriginal');
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects($this->never())->method('dispatch');
        $operations = new OriginalOperations($storage, new EventPublisher($dispatcher));

        $this->expectException(InvalidOriginalImageException::class);
        $this->expectExceptionMessage('The detected file type does not match the image header.');

        $operations->store($this->readImageFixture(), $sourcePath);
    }

    /**
     * @throws RandomException
     */
    public function testDeletesOriginalThroughApplication(): void
    {
        $storage = new LocalStorage($this->newStorageRootPath());
        $app = ImageDockApplication::withStorage($storage);
        $id = $app->storeOriginal($this->readImageFixture());

        $storage->storeVariant(
            $id,
            'legacy-thumbnail',
            new StoredImage('legacy bytes', 'image/webp'),
        );

        $this->assertTrue($app->deleteOriginal($id));
        $this->assertNull($app->getOriginal($id));
        $this->assertNull($app->getVariant($id, 'legacy-thumbnail'));
        $this->assertFalse($app->deleteOriginal($id));
    }

    #[DataProvider('originalDeletionFailures')]
    public function testPropagatesOriginalDeletionFailure(
        UnsupportedOperationException|OriginalDeletionException $failure,
    ): void {
        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('deleteOriginal')
            ->with('abc123')
            ->willThrowException($failure);

        $storage->expects($this->never())->method('findOriginal');

        $app = ImageDockApplication::withStorage($storage);

        $this->expectExceptionObject($failure);

        $app->deleteOriginal('abc123');
    }

    /**
     * @return iterable<string, array{
     *     UnsupportedOperationException|OriginalDeletionException
     * }>
     */
    public static function originalDeletionFailures(): iterable
    {
        yield 'unsupported operation' => [
            new UnsupportedOperationException('Original deletion is not supported.'),
        ];

        yield 'deletion failure' => [
            new OriginalDeletionException(
                'abc123',
                new RuntimeException('Could not remove a stored variant.'),
            ),
        ];
    }
}
