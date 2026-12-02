<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Core\Contracts\Storage\Naming\FileNamerInterface;
use ImageDock\Core\DTO\Storage\Naming\DefaultFileNamer;
use ImageDock\Core\Storage\Local\StoragePaths;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StoragePathsTest extends TestCase
{
    public function testPreservesWindowsUncStorageRoot(): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            $this->markTestSkipped('This test covers Windows path semantics.');
        }

        $paths = new StoragePaths(
            root: '\\\\serveur\partage\images',
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $this->assertSame(
            '\\\\serveur\partage\images\originals',
            $paths->originalsDirectory(),
        );
    }

    public function testRejectsWindowsUncStorageRootWithoutShare(): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            $this->markTestSkipped('This test covers Windows path semantics.');
        }

        $this->expectException(InvalidArgumentException::class);

        new StoragePaths(
            root: '\\\\serveur',
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );
    }

    public function testPreservesTrailingBackslashInLinuxStorageRoot(): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $this->markTestSkipped('This test covers Linux path semantics.');
        }

        $root = '/tmp/imagedock\\';
        $paths = new StoragePaths(
            root: $root,
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $this->assertSame($root . '/originals', $paths->originalsDirectory());
    }

    public function testRejectsStorageRootContainingNullByte(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new StoragePaths(
            root: "image\0dock",
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );
    }

    public function testRejectsNestedPathFromOriginalFileNamer(): void
    {
        $fileNamer = $this->createStub(FileNamerInterface::class);
        $fileNamer->method('nameOriginal')->willReturn('nested/image');

        $paths = new StoragePaths(
            root: '.imagedock',
            fileNamer: $fileNamer,
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $this->expectException(InvalidArgumentException::class);

        $paths->originalBasePath('abc123');
    }

    public function testRejectsNestedPathFromVariantFileNamer(): void
    {
        $fileNamer = $this->createStub(FileNamerInterface::class);
        $fileNamer->method('nameVariant')->willReturn('nested/thumbnail');

        $paths = new StoragePaths(
            root: '.imagedock',
            fileNamer: $fileNamer,
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );

        $this->expectException(InvalidArgumentException::class);

        $paths->variantBasePath('abc123', 'thumbnail');
    }

    #[DataProvider('storageRootUrls')]
    public function testRejectsUrlAsStorageRoot(string $root): void
    {
        $this->expectException(InvalidArgumentException::class);

        new StoragePaths(
            root: $root,
            fileNamer: new DefaultFileNamer(),
            originalsDirectory: 'originals',
            variantsDirectory: 'variants',
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function storageRootUrls(): array
    {
        return [
            'HTTP' => ['http://example.invalid/images'],
            'HTTPS uppercase' => ['HTTPS://example.invalid/images'],
            'FTP' => ['ftp://example.invalid/images'],
            'file URL' => ['file:///tmp/images'],
            'custom scheme' => ['custom+assets://bucket/images'],
        ];
    }
}
