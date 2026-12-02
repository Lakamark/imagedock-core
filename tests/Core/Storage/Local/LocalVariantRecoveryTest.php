<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Tests\Support\LocalVariantTestCase;
use Random\RandomException;
use RuntimeException;

final class LocalVariantRecoveryTest extends LocalVariantTestCase
{
    /**
     * @throws RandomException
     */
    public function testResumesInterruptedVariantDeletion(): void
    {
        [
            'root' => $root,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertFileExists($imagePath);
        $this->assertTrue(rename($referencePath, $tombstonePath));

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileExists($tombstonePath);

        $reopenedStorage = $this->createStorage($root);

        $this->assertTrue(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertFileDoesNotExist($imagePath);
        $this->assertFileDoesNotExist($tombstonePath);

        $this->assertNull(
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testCompletesInterruptedVariantDeletion(): void
    {
        [
            'root' => $root,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));
        $this->assertTrue(unlink($imagePath));

        $this->assertFileExists($tombstonePath);
        $this->assertFileDoesNotExist($imagePath);

        $reopenedStorage = $this->createStorage($root);

        $this->assertTrue(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertFileDoesNotExist($tombstonePath);

        $this->assertFalse(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsInvalidVariantTombstone(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));
        $this->assertSame(7, file_put_contents($tombstonePath, 'invalid'));

        $reopenedStorage = $this->createStorage($root);

        try {
            $reopenedStorage->deleteVariant('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );

            $this->assertFileExists($tombstonePath);
            $this->assertSame('invalid', file_get_contents($tombstonePath));

            $this->assertFileExists($imagePath);
            $this->assertSame($image->bytes, file_get_contents($imagePath));

            $this->assertEquals(
                $image,
                $reopenedStorage->findOriginal('abc123'),
            );
        }
    }

    /**
     * @throws RandomException
     */
    public function testPreservesTombstoneWhenRecoveryFails(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped(
                'This test requires Windows file permission semantics.',
            );
        }

        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));
        $this->assertTrue(chmod($imagePath, 0444));

        $reopenedStorage = $this->createStorage($root);

        try {
            try {
                $reopenedStorage->deleteVariant('abc123', 'thumbnail');

                $this->fail('Expected a variant deletion exception.');
            } catch (VariantDeletionException $exception) {
                $this->assertInstanceOf(
                    RuntimeException::class,
                    $exception->getPrevious(),
                );

                $this->assertFileExists($tombstonePath);
                $this->assertSame(
                    $version,
                    file_get_contents($tombstonePath),
                );

                $this->assertFileExists($imagePath);
                $this->assertSame(
                    $image->bytes,
                    file_get_contents($imagePath),
                );
            }
        } finally {
            if (is_file($imagePath)) {
                chmod($imagePath, 0666);
            }
        }

        $this->assertTrue(
            $reopenedStorage->deleteVariant('abc123', 'thumbnail'),
        );

        $this->assertFileDoesNotExist($tombstonePath);
        $this->assertFileDoesNotExist($imagePath);
    }

    /**
     * @throws RandomException
     */
    public function testPreservesExistingTombstone(): void
    {
        [
            'storage' => $storage,
            'basePath' => $basePath,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $previousVersion,
            'imagePath' => $previousImagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));

        $replacement = new StoredImage(
            'replacement bytes',
            'image/webp',
        );

        // Simulate a conflicting active version without triggering recovery.
        $currentVersion = bin2hex(random_bytes(16)) . '.webp';
        $currentImagePath = $basePath . '-' . $currentVersion;

        $this->assertSame(
            strlen($replacement->bytes),
            file_put_contents($currentImagePath, $replacement->bytes),
        );

        $this->assertSame(
            strlen($currentVersion),
            file_put_contents($referencePath, $currentVersion),
        );

        $this->assertNotSame($previousVersion, $currentVersion);

        try {
            $storage->deleteVariant('abc123', 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (VariantDeletionException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );

            $this->assertSame(
                $previousVersion,
                file_get_contents($tombstonePath),
            );

            $this->assertSame(
                $currentVersion,
                file_get_contents($referencePath),
            );

            $this->assertFileExists($previousImagePath);
            $this->assertFileExists($currentImagePath);

            $this->assertEquals(
                $replacement,
                $storage->findVariant('abc123', 'thumbnail'),
            );
        }
    }

    /**
     * @throws RandomException
     */
    public function testResumesPendingDeletionBeforeStoringVariant(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'basePath' => $basePath,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $previousVersion,
            'imagePath' => $previousImagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));

        $this->assertFileExists($tombstonePath);
        $this->assertFileExists($previousImagePath);
        $this->assertFileDoesNotExist($referencePath);

        $replacement = new StoredImage(
            'replacement bytes',
            'image/webp',
        );

        $reopenedStorage = $this->createStorage($root);

        $reopenedStorage->storeVariant(
            'abc123',
            'thumbnail',
            $replacement,
        );

        $this->assertFileDoesNotExist($tombstonePath);
        $this->assertFileDoesNotExist($previousImagePath);
        $this->assertFileExists($referencePath);

        $currentVersion = file_get_contents($referencePath);

        $this->assertIsString($currentVersion);
        $this->assertNotSame($previousVersion, $currentVersion);

        $this->assertFileExists($basePath . '-' . $currentVersion);

        $this->assertEquals(
            $replacement,
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testStoresVariantAfterInterruptedCleanup(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'basePath' => $basePath,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $previousVersion,
            'imagePath' => $previousImagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));
        $this->assertTrue(unlink($previousImagePath));

        $this->assertFileExists($tombstonePath);
        $this->assertFileDoesNotExist($previousImagePath);
        $this->assertFileDoesNotExist($referencePath);

        $replacement = new StoredImage(
            'replacement bytes',
            'image/webp',
        );

        $reopenedStorage = $this->createStorage($root);

        $reopenedStorage->storeVariant(
            'abc123',
            'thumbnail',
            $replacement,
        );

        $this->assertFileDoesNotExist($tombstonePath);
        $this->assertFileDoesNotExist($previousImagePath);
        $this->assertFileExists($referencePath);

        $currentVersion = file_get_contents($referencePath);

        $this->assertIsString($currentVersion);
        $this->assertNotSame($previousVersion, $currentVersion);

        $this->assertFileExists($basePath . '-' . $currentVersion);

        $this->assertEquals(
            $replacement,
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsPublicationWithInvalidTombstone(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'imagePath' => $imagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));

        $this->assertSame(
            7,
            file_put_contents($tombstonePath, 'invalid'),
        );

        $replacement = new StoredImage(
            'replacement bytes',
            'image/webp',
        );

        $reopenedStorage = $this->createStorage($root);

        try {
            $reopenedStorage->storeVariant(
                'abc123',
                'thumbnail',
                $replacement,
            );

            $this->fail('Expected a variant write exception.');
        } catch (VariantWriteException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );
        }

        $this->assertFileDoesNotExist($referencePath);
        $this->assertFileExists($tombstonePath);
        $this->assertFileExists($imagePath);

        $this->assertSame(
            'invalid',
            file_get_contents($tombstonePath),
        );

        $this->assertSame(
            $image->bytes,
            file_get_contents($imagePath),
        );

        $this->assertNull(
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );
    }

    /**
     * @throws RandomException
     */
    public function testRejectsPublicationWithConflictingReferences(): void
    {
        [
            'root' => $root,
            'image' => $image,
            'basePath' => $basePath,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $previousVersion,
            'imagePath' => $previousImagePath,
        ] = $this->createStoredVariantFixture();

        $this->assertTrue(rename($referencePath, $tombstonePath));

        $current = new StoredImage(
            'current bytes',
            'image/webp',
        );

        // Simulate conflicting references without triggering recovery.
        $currentVersion = bin2hex(random_bytes(16)) . '.webp';
        $currentImagePath = $basePath . '-' . $currentVersion;

        $this->assertSame(
            strlen($current->bytes),
            file_put_contents($currentImagePath, $current->bytes),
        );

        $this->assertSame(
            strlen($currentVersion),
            file_put_contents($referencePath, $currentVersion),
        );

        $replacement = new StoredImage(
            'replacement bytes',
            'image/png',
        );

        $reopenedStorage = $this->createStorage($root);

        try {
            $reopenedStorage->storeVariant(
                'abc123',
                'thumbnail',
                $replacement,
            );

            $this->fail('Expected a variant write exception.');
        } catch (VariantWriteException $exception) {
            $this->assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious(),
            );
        }

        $this->assertSame(
            $previousVersion,
            file_get_contents($tombstonePath),
        );

        $this->assertSame(
            $currentVersion,
            file_get_contents($referencePath),
        );

        $this->assertSame(
            $image->bytes,
            file_get_contents($previousImagePath),
        );

        $this->assertSame(
            $current->bytes,
            file_get_contents($currentImagePath),
        );

        $this->assertEquals(
            $current,
            $reopenedStorage->findVariant('abc123', 'thumbnail'),
        );

        $this->assertEquals(
            $image,
            $reopenedStorage->findOriginal('abc123'),
        );
    }
}
