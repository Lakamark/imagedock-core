<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Variant\UnconfiguredVariantException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Tests\Fixtures\Core\InMemoryStorage;
use ImageDock\Tests\Support\Application\ApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use Random\RandomException;

final class VariantOperationsTest extends ApplicationTestCase
{
    /**
     * @throws RandomException
     */
    public function testReadsStoredVariantThroughApplication(): void
    {
        $storage = new InMemoryStorage();
        $app = ImageDockApplication::withStorage($storage);
        $id = $app->storeOriginal($this->readImageFixture());

        $variant = new StoredImage('thumbnail bytes', 'image/webp');

        $storage->storeVariant($id, 'thumbnail', $variant);

        $this->assertEquals(
            $variant,
            $app->getVariant($id, 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function testGeneratesConfiguredVariantByName(): void
    {
        $thumbnail = new StoredImage('thumbnail bytes', 'image/webp');
        $generator = $this->createSuccessfulVariantGenerator($thumbnail);

        $app = $this->createInMemoryApplication(
            variantGenerators: [
                'thumbnail' => $generator,
            ],
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $result = $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertEquals($thumbnail, $result);
        $this->assertEquals(
            $thumbnail,
            $app->getVariant($id, 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function testRegeneratesExistingVariantByName(): void
    {
        $storage = new InMemoryStorage();
        $replacement = new StoredImage('new thumbnail bytes', 'image/webp');
        $generator = $this->createSuccessfulVariantGenerator($replacement);

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            variantGenerators: [
                'thumbnail' => $generator,
            ],
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $storage->storeVariant(
            $id,
            'thumbnail',
            new StoredImage('old thumbnail bytes', 'image/webp'),
        );

        $result = $app->regenerateVariant($id, 'thumbnail');

        $this->assertEquals($replacement, $result);
        $this->assertEquals(
            $replacement,
            $app->getVariant($id, 'thumbnail'),
        );
    }

    public function testRejectsUnconfiguredVariantName(): void
    {
        $app = $this->createInMemoryApplication();

        try {
            $app->getOrGenerateVariant('abc123', 'thumbail');
        } catch (UnconfiguredVariantException $exception) {
            $this->assertSame('thumbail', $exception->variantName);

            return;
        }

        $this->fail(
            'Expected the application to reject an unconfigured variant name.',
        );
    }

    /**
     * @throws RandomException
     */
    public function testGeneratesAndPersistsConfiguredThumbnailThroughApplication(): void
    {
        $config = $this->createApplicationConfig();
        $app = $this->createApplicationWithThumbnail($config);

        $id = $app->storeOriginalFromFile($this->imageFixturePath());

        $app->getOrGenerateVariant($id, 'thumbnail');

        $reader = ImageDockApplication::fromConfig($config);
        $thumbnail = $reader->getVariant($id, 'thumbnail');

        $this->assertNotNull($thumbnail);
        $this->assertSame('image/webp', $thumbnail->mediaType);

        $info = getimagesizefromstring($thumbnail->bytes);

        $this->assertIsArray($info);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame([120, 40], [$info[0], $info[1]]);
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function testDeletesConfiguredVariant(): void
    {
        $storage = new InMemoryStorage();
        $generator = $this->createUnusedVariantGenerator();

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            variantGenerators: [
                'thumbnail' => $generator,
            ],
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $storage->storeVariant(
            $id,
            'thumbnail',
            new StoredImage('thumbnail bytes', 'image/webp'),
        );

        $this->assertTrue(
            $app->deleteVariant($id, 'thumbnail'),
        );

        $this->assertNull(
            $app->getVariant($id, 'thumbnail'),
        );

        $this->assertSame(
            ['thumbnail'],
            $app->getConfiguredVariantNames(),
        );
    }

    /**
     * @throws RandomException
     */
    public function testDeletesUnconfiguredVariant(): void
    {
        $storage = new InMemoryStorage();
        $app = ImageDockApplication::withStorage($storage);

        $id = $app->storeOriginal($this->readImageFixture());

        $storage->storeVariant(
            $id,
            'legacy-thumbnail',
            new StoredImage('legacy bytes', 'image/webp'),
        );

        $this->assertSame([], $app->getConfiguredVariantNames());

        $this->assertTrue(
            $app->deleteVariant($id, 'legacy-thumbnail'),
        );

        $this->assertNull(
            $app->getVariant($id, 'legacy-thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testReturnsFalseWhenVariantIsMissing(): void
    {
        $app = $this->createInMemoryApplication();
        $id = $app->storeOriginal($this->readImageFixture());

        $this->assertFalse(
            $app->deleteVariant($id, 'thumbnail'),
        );

        $this->assertNotNull(
            $app->getOriginal($id),
        );

        $this->assertNull(
            $app->getVariant($id, 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testDeletesPersistedVariantThroughApplication(): void
    {
        $config = $this->createApplicationConfig();
        $app = $this->createApplicationWithThumbnail($config);

        $id = $app->storeOriginal($this->readImageFixture());

        $thumbnail = $app->getOrGenerateVariant($id, 'thumbnail');

        $reader = ImageDockApplication::fromConfig($config);

        $this->assertEquals(
            $thumbnail,
            $reader->getVariant($id, 'thumbnail'),
        );

        $this->assertTrue(
            $reader->deleteVariant($id, 'thumbnail'),
        );

        $this->assertNull(
            $reader->getVariant($id, 'thumbnail'),
        );

        $this->assertNotNull(
            $reader->getOriginal($id),
        );

        $this->assertFalse(
            $app->deleteVariant($id, 'thumbnail'),
        );
    }

    #[DataProvider('variantDeletionFailures')]
    public function testPropagatesVariantDeletionFailure(
        UnsupportedOperationException|VariantDeletionException $failure,
    ): void {
        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('deleteVariant')
            ->with('abc123', 'thumbnail')
            ->willThrowException($failure);

        $storage->expects($this->never())
            ->method('findOriginal');

        $storage->expects($this->never())
            ->method('findVariant');

        $app = ImageDockApplication::withStorage($storage);

        $this->expectExceptionObject($failure);

        $app->deleteVariant('abc123', 'thumbnail');
    }

    /**
     * @return iterable<string, array{
     *     UnsupportedOperationException|VariantDeletionException
     * }>
     */
    public static function variantDeletionFailures(): iterable
    {
        yield 'unsupported operation' => [
            new UnsupportedOperationException(
                'Variant deletion is not supported.',
            ),
        ];

        yield 'deletion failure' => [
            new VariantDeletionException(
                'Could not delete the variant.',
            ),
        ];
    }
}
