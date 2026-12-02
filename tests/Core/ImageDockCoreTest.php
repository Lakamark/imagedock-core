<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core;

use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Core\Exception\Original\OriginalNotFoundException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantGenerationException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Tests\Fixtures\Core\InMemoryStorage;
use ImageDock\Tests\Support\CoreTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\RandomException;

final class ImageDockCoreTest extends CoreTestCase
{
    /**
     * @throws RandomException
     */
    public function testSharesStoredOriginal(): void
    {
        $bytes = $this->readImageFixture();
        $storage = new InMemoryStorage();

        $writer = $this->createCore($storage);
        $reader = $this->createCore($storage);

        $id = $writer->storeOriginal($bytes);

        $this->assertNotSame('', $id);
        $this->assertEquals(
            new StoredImage($bytes, 'image/png'),
            $reader->getOriginal($id),
        );
    }

    public function testReturnsMissingOriginal(): void
    {
        $this->assertNull(
            $this->createCore()->getOriginal('missing'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsInvalidImage(): void
    {
        $storage = $this->createMock(StorageInterface::class);
        $storage->expects($this->never())->method('storeOriginal');

        $this->expectException(InvalidOriginalImageException::class);

        $this->createCore($storage)->storeOriginal('plain text');
    }

    #[DataProvider('unavailableOriginalOutcomes')]
    public function testDoesNotGenerateWithoutOriginal(
        ?OriginalReadException $failure,
    ): void {
        $storage = $this->createMock(StorageInterface::class);

        $read = $storage->expects($this->once())
            ->method('findOriginal')
            ->with('abc123');

        $storage->expects($this->never())->method('storeVariant');

        $generator = $this->createMock(VariantGeneratorInterface::class);
        $generator->expects($this->never())->method('generate');

        if ($failure !== null) {
            $read->willThrowException($failure);
            $this->expectExceptionObject($failure);
        } else {
            $read->willReturn(null);
            $this->expectException(OriginalNotFoundException::class);
        }

        $this->createCore($storage)->generateVariant(
            'abc123',
            'thumbnail',
            $generator,
        );
    }

    /**
     * @throws RandomException
     */
    public function testGeneratesAndStoresVariant(): void
    {
        $original = $this->createStoredImage();
        $generated = new StoredImage('thumbnail bytes', 'image/webp');

        $storage = new InMemoryStorage();
        $core = $this->createCore($storage);
        $id = $core->storeOriginal($original->bytes);

        $generator = $this->createMock(VariantGeneratorInterface::class);
        $generator->expects($this->once())
            ->method('generate')
            ->with($original)
            ->willReturn($generated);

        $core->generateVariant($id, 'thumbnail', $generator);

        $this->assertEquals(
            $generated,
            $storage->findVariant($id, 'thumbnail'),
        );
    }

    public function testDoesNotStoreFailedGeneration(): void
    {
        $original = $this->createStoredImage();
        $failure = new VariantGenerationException(
            'Could not encode the variant.',
        );

        $storage = $this->createMock(StorageInterface::class);
        $storage->expects($this->once())
            ->method('findOriginal')
            ->with('abc123')
            ->willReturn($original);

        $storage->expects($this->never())->method('storeVariant');

        $generator = $this->createMock(VariantGeneratorInterface::class);
        $generator->expects($this->once())
            ->method('generate')
            ->with($original)
            ->willThrowException($failure);

        $this->expectExceptionObject($failure);

        $this->createCore($storage)->generateVariant(
            'abc123',
            'thumbnail',
            $generator,
        );
    }

    public function testGeneratesMissingVariant(): void
    {
        $original = $this->createStoredImage();
        $generated = new StoredImage('thumbnail bytes', 'image/webp');

        $storage = new InMemoryStorage();
        $storage->storeOriginal('abc123', $original);

        $generator = $this->createMock(VariantGeneratorInterface::class);
        $generator->expects($this->once())
            ->method('generate')
            ->with($original)
            ->willReturn($generated);

        $core = $this->createCore($storage);

        $this->assertEquals(
            $generated,
            $core->getOrGenerateVariant('abc123', 'thumbnail', $generator),
        );

        $this->assertEquals(
            $generated,
            $core->getVariant('abc123', 'thumbnail'),
        );
    }

    #[DataProvider('storedVariantOutcomes')]
    public function testDoesNotRegenerateStoredVariant(
        StoredImage|VariantReadException $outcome,
    ): void {
        $storage = $this->createMock(StorageInterface::class);

        $read = $storage->expects($this->once())
            ->method('findVariant')
            ->with('abc123', 'thumbnail');

        $storage->expects($this->never())->method('findOriginal');
        $storage->expects($this->never())->method('storeVariant');

        $generator = $this->createMock(VariantGeneratorInterface::class);
        $generator->expects($this->never())->method('generate');

        $core = $this->createCore($storage);

        if ($outcome instanceof VariantReadException) {
            $read->willThrowException($outcome);
            $this->expectExceptionObject($outcome);

            $core->getOrGenerateVariant('abc123', 'thumbnail', $generator);

            return;
        }

        $read->willReturn($outcome);

        $this->assertSame(
            $outcome,
            $core->getOrGenerateVariant('abc123', 'thumbnail', $generator),
        );
    }

    /**
     * @return array<string, array{OriginalReadException|null}>
     */
    public static function unavailableOriginalOutcomes(): array
    {
        return [
            'original is missing' => [null],
            'original read fails' => [
                new OriginalReadException("Could not read original 'abc123'."),
            ],
        ];
    }

    /**
     * @return array<string, array{StoredImage|VariantReadException}>
     */
    public static function storedVariantOutcomes(): array
    {
        return [
            'variant is readable' => [
                new StoredImage('cached thumbnail bytes', 'image/webp'),
            ],
            'variant read fails' => [
                new VariantReadException("Could not read variant 'thumbnail'."),
            ],
        ];
    }

    /**
     * @throws RandomException
     */
    public function testRegeneratesDeletedVariant(): void
    {
        $original = $this->createStoredImage();
        $thumbnail = new StoredImage('thumbnail bytes', 'image/webp');
        $preview = new StoredImage('preview bytes', 'image/webp');

        $storage = new InMemoryStorage();
        $core = $this->createCore($storage);

        $id = $core->storeOriginal($original->bytes);

        $storage->storeVariant($id, 'thumbnail', $thumbnail);
        $storage->storeVariant($id, 'preview', $preview);

        $this->assertTrue(
            $core->deleteVariant($id, 'thumbnail'),
        );

        $this->assertNull(
            $core->getVariant($id, 'thumbnail'),
        );

        $this->assertFalse(
            $core->deleteVariant($id, 'thumbnail'),
        );

        $this->assertEquals(
            $original,
            $core->getOriginal($id),
        );

        $this->assertEquals(
            $preview,
            $core->getVariant($id, 'preview'),
        );

        $generator = $this->createMock(VariantGeneratorInterface::class);

        $generator->expects($this->once())
            ->method('generate')
            ->with($original)
            ->willReturn($thumbnail);

        $this->assertEquals(
            $thumbnail,
            $core->getOrGenerateVariant($id, 'thumbnail', $generator),
        );

        $this->assertEquals(
            $thumbnail,
            $core->getVariant($id, 'thumbnail'),
        );
    }

    #[DataProvider('variantDeletionOutcomes')]
    public function testReturnsVariantDeletionResult(bool $deleted): void
    {
        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('deleteVariant')
            ->with('abc123', 'thumbnail')
            ->willReturn($deleted);

        $storage->expects($this->never())->method('findOriginal');
        $storage->expects($this->never())->method('findVariant');

        $this->assertSame(
            $deleted,
            $this->createCore($storage)->deleteVariant(
                'abc123',
                'thumbnail',
            ),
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

        $storage->expects($this->never())->method('findOriginal');
        $storage->expects($this->never())->method('findVariant');

        $this->expectExceptionObject($failure);

        $this->createCore($storage)->deleteVariant(
            'abc123',
            'thumbnail',
        );
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function variantDeletionOutcomes(): array
    {
        return [
            'variant is deleted' => [true],
            'variant is missing' => [false],
        ];
    }

    /**
     * @return array<string, array{UnsupportedOperationException|VariantDeletionException}>
     */
    public static function variantDeletionFailures(): array
    {
        return [
            'deletion is unsupported' => [
                new UnsupportedOperationException(
                    'Variant deletion is not supported.',
                ),
            ],
            'deletion fails' => [
                new VariantDeletionException(
                    "Could not delete variant 'thumbnail'.",
                ),
            ],
        ];
    }
}
