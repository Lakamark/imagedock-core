<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Storage\LocalStorage;
use Random\RandomException;

/**
 * Provides reusable storage fixtures for storage-related tests.
 *
 * Temporary storage paths and their cleanup are managed by BaseTestCase.
 */
abstract class StorageTestCase extends BaseTestCase
{
    /**
     * Create a local storage instance using a temporary storage path.
     *
     * @param string|null $root An existing registered temporary storage path.
     *
     * @throws RandomException If a temporary storage path cannot be generated.
     */
    protected function createStorage(?string $root = null): LocalStorage
    {
        return new LocalStorage(
            $root ?? $this->newStorageRootPath(),
        );
    }

    /**
     * Create a stored PNG image from the default image fixture.
     */
    protected function createStoredImage(): StoredImage
    {
        return new StoredImage(
            $this->readImageFixture(),
            'image/png',
        );
    }

    /**
     * Create a storage instance containing an original and its variants.
     *
     * Each variant initially contains the same image as the original.
     *
     * @param list<string> $variantNames The variant names to store.
     * @param string $originalId The ID assigned to the original.
     *
     * @throws RandomException
     */
    protected function createStorageWithVariants(
        array $variantNames,
        string $originalId = 'abc123',
    ): LocalStorage {
        $storage = $this->createStorage();
        $image = $this->createStoredImage();

        $storage->storeOriginal($originalId, $image);

        foreach ($variantNames as $variantName) {
            $storage->storeVariant($originalId, $variantName, $image);
        }

        return $storage;
    }
}
