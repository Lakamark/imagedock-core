<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Storage\LocalStorage;
use ImageDock\Tests\Support\Application\ApplicationTestCase;
use Random\RandomException;

final class ListingOperationsTest extends ApplicationTestCase
{
    /**
     * @throws RandomException
     */
    public function testListsStoredImagesThroughApplication(): void
    {
        $storage = new LocalStorage($this->newStorageRootPath());
        $app = ImageDockApplication::withStorage($storage);
        $id = $app->storeOriginal($this->readImageFixture());

        $storage->storeVariant(
            $id,
            'legacy-thumbnail',
            new StoredImage('legacy bytes', 'image/webp'),
        );

        $this->assertSame([$id], $app->listOriginals());
        $this->assertSame(['legacy-thumbnail'], $app->listVariants($id));
    }

    public function testRejectsUnsupportedOriginalListing(): void
    {
        $app = $this->createInMemoryApplication();

        $this->expectException(UnsupportedOperationException::class);

        $app->listOriginals();
    }

    public function testRejectsUnsupportedVariantListing(): void
    {
        $app = $this->createInMemoryApplication();

        $this->expectException(UnsupportedOperationException::class);

        $app->listVariants('abc123');
    }
}
