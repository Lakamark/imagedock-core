<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Storage\LocalStorage;
use Random\RandomException;

/**
 * Provides reusable fixtures for local variant storage tests.
 */
abstract class LocalVariantTestCase extends StorageTestCase
{
    /**
     * Create a storage instance containing an original and a named variant.
     *
     * The returned paths identify the current reference, the stored image
     * version, and the associated persistent deletion marker.
     *
     * @param string $originalId The original image ID.
     * @param string $variantName The variant name.
     *
     * @return array{
     *     root: string,
     *     storage: LocalStorage,
     *     image: StoredImage,
     *     basePath: string,
     *     referencePath: string,
     *     tombstonePath: string,
     *     version: string,
     *     imagePath: string
     * }
     *
     * @throws RandomException
     */
    protected function createStoredVariantFixture(
        string $originalId = 'abc123',
        string $variantName = 'thumbnail',
    ): array {
        $root = $this->newStorageRootPath();
        $storage = $this->createStorage($root);
        $image = $this->createStoredImage();

        $storage->storeOriginal($originalId, $image);
        $storage->storeVariant($originalId, $variantName, $image);

        $basePath = $this->path(
            $root,
            'variants',
            $originalId,
            $variantName,
        );

        $referencePath = $basePath . '.current';
        $tombstonePath = $basePath . '.deleting';

        $version = file_get_contents($referencePath);

        $this->assertIsString($version);

        return [
            'root' => $root,
            'storage' => $storage,
            'image' => $image,
            'basePath' => $basePath,
            'referencePath' => $referencePath,
            'tombstonePath' => $tombstonePath,
            'version' => $version,
            'imagePath' => $basePath . '-' . $version,
        ];
    }
}
