<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Tests\Support\LocalVariantTestCase;
use Random\RandomException;
use RuntimeException;

final class LocalVariantDeletionTest extends LocalVariantTestCase
{
    /**
     * @throws RandomException
     */
    public function testDeletesVariant(): void
    {
        $storage = $this->createStorageWithVariants(['thumbnail']);

        $this->assertTrue($storage->deleteVariant('abc123', 'thumbnail'));
        $this->assertNull($storage->findVariant('abc123', 'thumbnail'));
    }

    /**
     * @throws RandomException
     */
    public function testDeleteMissingVariant(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $this->assertFalse($storage->deleteVariant('abc123', 'thumbnail'));
        $this->assertDirectoryDoesNotExist($root);
    }

    /**
     * @throws RandomException
     */
    public function testDeletesVariantOnlyOnce(): void
    {
        $storage = $this->createStorageWithVariants(['thumbnail']);

        $this->assertTrue($storage->deleteVariant('abc123', 'thumbnail'));
        $this->assertFalse($storage->deleteVariant('abc123', 'thumbnail'));
    }

    /**
     * @throws RandomException
     */
    public function testDeleteVariantPreservesOriginal(): void
    {
        $storage = $this->createStorageWithVariants(['thumbnail']);
        $original = $storage->findOriginal('abc123');

        $this->assertNotNull($original);
        $this->assertTrue($storage->deleteVariant('abc123', 'thumbnail'));
        $this->assertEquals($original, $storage->findOriginal('abc123'));
    }

    /**
     * @throws RandomException
     */
    public function testDeleteVariantPreservesOtherVariants(): void
    {
        $storage = $this->createStorageWithVariants([
            'thumbnail',
            'preview',
            'large',
        ]);

        $preview = $storage->findVariant('abc123', 'preview');
        $large = $storage->findVariant('abc123', 'large');

        $this->assertNotNull($preview);
        $this->assertNotNull($large);

        $this->assertTrue($storage->deleteVariant('abc123', 'thumbnail'));

        $this->assertNull($storage->findVariant('abc123', 'thumbnail'));
        $this->assertEquals($preview, $storage->findVariant('abc123', 'preview'));
        $this->assertEquals($large, $storage->findVariant('abc123', 'large'));
    }

    /**
     * @throws RandomException
     */
    public function testRecreatesDeletedVariant(): void
    {
        $storage = $this->createStorageWithVariants(['thumbnail']);
        $replacement = new StoredImage('replacement bytes', 'image/webp');

        $this->assertTrue(
            $storage->deleteVariant('abc123', 'thumbnail'),
        );

        $storage->storeVariant('abc123', 'thumbnail', $replacement);

        $this->assertEquals(
            $replacement,
            $storage->findVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsInvalidReferenceDuringDeletion(): void
    {
        [
            'storage' => $storage,
            'referencePath' => $referencePath,
        ] = $this->createStoredVariantFixture();

        $this->assertSame(
            7,
            file_put_contents($referencePath, 'invalid'),
        );

        $this->expectException(VariantDeletionException::class);

        $storage->deleteVariant('abc123', 'thumbnail');
    }

    /**
     * @throws RandomException
     */
    public function testPreservesReferenceWhenVariantFileIsMissing(): void
    {
        [
            'storage' => $storage,
            'referencePath' => $referencePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(unlink($imagePath));

        try {
            $storage->deleteVariant('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );

            $this->assertFileExists($referencePath);
            $this->assertSame($version, file_get_contents($referencePath));
        }
    }

    /**
     * @throws RandomException
     */
    public function testPreservesReadOnlyVariant(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Requires Windows file permissions.');
        }

        [
            'storage' => $storage,
            'image' => $image,
            'referencePath' => $referencePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(chmod($imagePath, 0444));

        try {
            $storage->deleteVariant('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );

            $this->assertFileExists($referencePath);
            $this->assertFileExists($imagePath);
            $this->assertSame($version, file_get_contents($referencePath));
            $this->assertSame($image->bytes, file_get_contents($imagePath));
        } finally {
            if (is_file($imagePath)) {
                chmod($imagePath, 0666);
            }
        }
    }

    /**
     * @throws RandomException
     */
    public function testRejectsVariantDeletionWhenLockIsUnavailable(): void
    {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);

        $storage->storeOriginal('abc123', $this->createStoredImage());

        $lockPath = $this->path($root, '.imagedock.lock');

        $this->assertFileExists($lockPath);
        $this->assertTrue(unlink($lockPath));
        $this->assertTrue(mkdir($lockPath));

        $this->expectException(VariantDeletionException::class);

        $storage->deleteVariant('abc123', 'thumbnail');
    }
}
