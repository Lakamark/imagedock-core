<?php

declare(strict_types=1);

namespace ImageDock\Tests\Integration\Storage;

use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Engine\GDEngine;
use ImageDock\Core\ImageDockCore;
use ImageDock\Core\Storage\LocalStorage;
use ImageDock\Core\Variant\FitMode;
use ImageDock\Core\Variant\OutputFormat;
use ImageDock\Core\Variant\VariantGenerator;
use ImageDock\Tests\Support\BaseTestCase;
use Random\RandomException;

final class ImageDockCoreStorageTest extends BaseTestCase
{
    /**
     * @throws RandomException
     */
    public function testStoresOriginalPngUnderItsRecordId(): void
    {
        $bytes = $this->readImageFixture();
        $root = $this->newStorageRootPath();
        $expectedPath = $root . '/originals/abc123.png';

        $storage = new LocalStorage($root);
        $storage->storeOriginal('abc123', new StoredImage($bytes, 'image/png'));

        $this->assertFileExists($expectedPath);
        $this->assertSame($bytes, file_get_contents($expectedPath));
    }

    /**
     * @throws RandomException
     */
    public function testGeneratesAndPersistsPngThumbnail(): void
    {
        $root = $this->newStorageRootPath();
        $storage = new LocalStorage($root);
        $core = new ImageDockCore($storage);

        $id = $core->storeOriginal($this->readImageFixture());
        $generator = new VariantGenerator(
            new VariantDefinition(
                maxWidth: 120,
                maxHeight: 120,
                mode: FitMode::Contain,
                outputFormat: OutputFormat::Png,
            ),
            new GDEngine(),
        );

        $core->generateVariant($id, 'thumbnail', $generator);

        $reader = new ImageDockCore(new LocalStorage($root));
        $thumbnail = $reader->getVariant($id, 'thumbnail');

        $this->assertNotNull($thumbnail);
        $this->assertSame('image/png', $thumbnail->mediaType);

        $dimensions = getimagesizefromstring($thumbnail->bytes);
        $this->assertIsArray($dimensions);
        $this->assertSame([120, 40], [$dimensions[0], $dimensions[1]]);
    }
}
