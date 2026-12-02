<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Tests\Support\LocalVariantTestCase;
use Random\RandomException;
use RuntimeException;

final class LocalVariantLifecycleTest extends LocalVariantTestCase
{
    /**
     * @throws RandomException
     */
    public function testReplacesNamedVariantAcrossMediaTypes(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $storage->storeOriginal('abc123', $this->createStoredImage());

        $storage->storeVariant(
            'abc123',
            'thumbnail',
            new StoredImage('png bytes', 'image/png'),
        );

        $storage->storeVariant(
            'abc123',
            'thumbnail',
            new StoredImage('webp bytes', 'image/webp'),
        );

        $variant = $this->createStorage($root)->findVariant(
            'abc123',
            'thumbnail',
        );

        $this->assertNotNull($variant);
        $this->assertSame('webp bytes', $variant->bytes);
        $this->assertSame('image/webp', $variant->mediaType);
    }

    /**
     * @throws RandomException
     */
    public function testRejectsInvalidVariantReference(): void
    {
        [
            'storage' => $storage,
            'referencePath' => $referencePath,
        ] = $this->createStoredVariantFixture();

        $this->assertFileExists($referencePath);

        $invalidReference = 'invalid';

        $this->assertSame(
            strlen($invalidReference),
            file_put_contents($referencePath, $invalidReference),
        );

        $this->expectException(VariantReadException::class);

        $storage->findVariant('abc123', 'thumbnail');
    }

    /**
     * @throws RandomException
     */
    public function testCleansUpWhenVariantPublicationFails(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $image = $this->createStoredImage();

        $storage->storeOriginal('abc123', $image);

        $directory = $this->path($root, 'variants', 'abc123');

        $this->assertTrue(
            mkdir($this->path($directory, 'thumbnail.current'), 0700, true),
        );

        try {
            $storage->storeVariant('abc123', 'thumbnail', $image);
            $this->fail('The variant was published despite the blocked reference path.');
        } catch (VariantWriteException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );
        }

        $this->assertSame(
            ['.', '..', 'thumbnail.current'],
            scandir($directory),
        );
    }

    /**
     * @throws RandomException
     */
    public function testFindMissingVariantDoesNotInitializeStorage(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $this->assertNull($storage->findVariant('abc123', 'thumbnail'));
        $this->assertFileDoesNotExist($root);
    }

    /**
     * @throws RandomException
     */
    public function testRejectsMissingVariantReadWhenLockIsUnavailable(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $storage->storeOriginal('abc123', $this->createStoredImage());

        $lockPath = $this->path($root, '.imagedock.lock');

        $this->assertFileExists($lockPath);
        $this->assertTrue(unlink($lockPath));
        $this->assertTrue(mkdir($lockPath));

        $this->expectException(VariantReadException::class);

        $storage->findVariant('abc123', 'thumbnail');
    }

    /**
     * @throws RandomException
     */
    public function testFindMissingVariantInEmptyStorage(): void
    {
        $root = $this->newStorageRootPath();

        $this->assertTrue(mkdir($root));

        $storage = $this->createStorage($root);

        $this->assertNull(
            $storage->findVariant('abc123', 'thumbnail')
        );

        $this->assertFileDoesNotExist($this->path($root, '.imagedock.lock'));
    }
}
