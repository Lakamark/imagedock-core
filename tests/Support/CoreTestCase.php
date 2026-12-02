<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support;

use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\ImageDockCore;
use ImageDock\Tests\Fixtures\Core\InMemoryStorage;

/**
 * Provides reusable fixtures for ImageDock Core tests.
 */
abstract class CoreTestCase extends BaseTestCase
{
    /**
     * Create a Core instance with the provided storage adapter.
     *
     * A new in-memory storage adapter is used by default.
     *
     * @param StorageInterface|null $storage The optional storage adapter.
     */
    protected function createCore(
        ?StorageInterface $storage = null,
    ): ImageDockCore {
        return new ImageDockCore(
            $storage ?? new InMemoryStorage(),
        );
    }

    /**
     * Create a stored image from an image fixture.
     *
     * @param string $fileName The image fixture filename.
     * @param string $mediaType The media type of the image.
     */
    protected function createStoredImage(
        string $fileName = 'original.png',
        string $mediaType = 'image/png',
    ): StoredImage {
        return new StoredImage(
            $this->readImageFixture($fileName),
            $mediaType,
        );
    }
}
