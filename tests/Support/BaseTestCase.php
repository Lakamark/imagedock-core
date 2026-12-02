<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support;

use PHPUnit\Framework\TestCase;
use Random\RandomException;
use RuntimeException;

abstract class BaseTestCase extends TestCase
{
    /** @var list<string> */
    private array $temporaryStorageRoots = [];

    /**
     * Join filesystem path segments using the platform-specific separator.
     *
     * @param string ...$segments The path segments to join.
     *
     * @return string The resulting filesystem path.
     */
    protected function path(string ...$segments): string
    {
        return implode(DIRECTORY_SEPARATOR, $segments);
    }

    /**
     * Read the bytes of an image fixture.
     *
     * @param string $fileName The image fixture filename.
     *
     * @return string The raw image bytes.
     */
    protected function readImageFixture(
        string $fileName = 'original.png',
    ): string {
        $path = $this->imageFixturePath($fileName);

        $this->assertFileIsReadable(
            $path,
            "Cannot read the image fixture at $path.",
        );

        $bytes = file_get_contents($path);

        $this->assertIsString(
            $bytes,
            "Cannot load the image fixture at $path.",
        );

        return $bytes;
    }

    /**
     * Register a temporary storage path for cleanup after the test.
     *
     * @throws RandomException If a random directory name cannot be generated.
     */
    protected function newStorageRootPath(): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'imagedock-' . bin2hex(random_bytes(8));
        $this->temporaryStorageRoots[] = $path;

        return $path;
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->temporaryStorageRoots as $path) {
                $this->removeTemporaryPath($path);
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Remove a temporary path and its contents without following symbolic links.
     */
    private function removeTemporaryPath(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            if (!unlink($path)) {
                throw new RuntimeException("Cannot remove temporary file: $path");
            }

            return;
        }

        if (!is_dir($path)) {
            return;
        }

        $entries = scandir($path);

        if ($entries === false) {
            throw new RuntimeException("Cannot list temporary directory: $path");
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $this->removeTemporaryPath($path . DIRECTORY_SEPARATOR . $entry);
        }

        if (!rmdir($path)) {
            throw new RuntimeException("Cannot remove temporary directory: $path");
        }
    }

    /**
     * Resolve the filesystem path of an image fixture.
     *
     * @param string $fileName The image fixture filename.
     *
     * @return string The absolute path to the image fixture.
     */
    protected function imageFixturePath(
        string $fileName = 'original.png',
    ): string {
        return $this->path(
            dirname(__DIR__),
            'Fixtures',
            'Images',
            $fileName,
        );
    }
}
