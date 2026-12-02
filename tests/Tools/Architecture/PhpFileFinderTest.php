<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tools\Architecture\Discovery\PhpFileFinder;
use ImageDock\Tools\Exceptions\Architecture\InvalidSearchDirectoryException;
use PHPUnit\Framework\TestCase;
use Random\RandomException;

final class PhpFileFinderTest extends TestCase
{
    public function testFindsPhpFileInDirectory(): void
    {
        $directory = str_replace('\\', '/', dirname(__DIR__, 2))
            . '/Fixtures/Architecture/FileFinder/SingleFile';

        $finder = new PhpFileFinder();

        $this->assertSame(
            [$directory . '/Example.php'],
            $finder->find($directory)
        );
    }

    public function testFindsPhpFilesRecursively(): void
    {
        $directory = str_replace('\\', '/', dirname(__DIR__, 2))
            . '/Fixtures/Architecture/FileFinder/NestedFiles';

        $finder = new PhpFileFinder();

        $this->assertEqualsCanonicalizing(
            [
                $directory . '/Example.php',
                $directory . '/Nested/Child.php',
            ],
            $finder->find($directory)
        );
    }

    public function testIgnoresNonPhpFiles(): void
    {
        $directory = str_replace('\\', '/', dirname(__DIR__, 2))
            . '/Fixtures/Architecture/FileFinder/NestedFiles';

        $finder = new PhpFileFinder();

        $this->assertEqualsCanonicalizing(
            [
                $directory . '/Example.php',
                $directory . '/Nested/Child.php',
            ],
            $finder->find($directory)
        );
    }

    public function testReturnsFilesInLexicographicalOrder(): void
    {
        $directory = str_replace('\\', '/', dirname(__DIR__, 2))
            . '/Fixtures/Architecture/FileFinder/NestedFiles';

        $finder = new PhpFileFinder();

        $this->assertSame(
            [
                $directory . '/Example.php',
                $directory . '/Nested/Child.php',
            ],
            $finder->find($directory)
        );
    }

    public function testFindsOnlyPhpFilesInComplexDirectory(): void
    {
        $directory = str_replace('\\', '/', dirname(__DIR__, 2))
            . '/Fixtures/Architecture/FileFinder/MixedFiles';

        $finder = new PhpFileFinder();

        $this->assertSame(
            [
                $directory . '/Alpha.php',
                $directory . '/Nested/Beta.php',
                $directory . '/Nested/Deep/Delta.php',
                $directory . '/Nested/Gamma.php',
                $directory . '/Zebra.php',
            ],
            $finder->find($directory)
        );
    }

    public function testReturnsAbsolutePathsFromRelativeDirectory(): void
    {
        $directory = 'tests/Fixtures/Architecture/FileFinder/SingleFile';

        $expectedDirectory = str_replace('\\', '/', dirname(__DIR__, 2))
            . '/Fixtures/Architecture/FileFinder/SingleFile';

        $finder = new PhpFileFinder();

        $this->assertSame(
            [$expectedDirectory . '/Example.php'],
            $finder->find($directory)
        );
    }

    public function testRejectsNonExistentDirectory(): void
    {
        $directory = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/FileFinder/NonExistent';

        $finder = new PhpFileFinder();

        $this->expectException(InvalidSearchDirectoryException::class);
        $this->expectExceptionMessageIs(
            'The search directory could not be resolved.'
        );

        $finder->find($directory);
    }

    public function testRejectsFileAsSearchDirectory(): void
    {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/FileFinder/SingleFile/Example.php';

        $finder = new PhpFileFinder();

        $this->expectException(InvalidSearchDirectoryException::class);
        $this->expectExceptionMessage(
            'The search path must be a directory.'
        );

        $finder->find($path);
    }

    /**
     * @throws RandomException
     */
    public function testReturnsEmptyListForEmptyDirectory(): void
    {
        $directory = sys_get_temp_dir()
            . '/imagedock-' . bin2hex(random_bytes(8));

        mkdir($directory);

        try {
            $finder = new PhpFileFinder();

            $this->assertSame([], $finder->find($directory));
        } finally {
            rmdir($directory);
        }
    }

    public function testPreservesBackslashInLinuxFilename(): void
    {
        if (PHP_OS_FAMILY !== 'Linux') {
            $this->markTestSkipped('This test requires Linux.');
        }

        $directory = sys_get_temp_dir()
            . '/imagedock-' . bin2hex(random_bytes(8));

        mkdir($directory);

        $path = $directory . '/Example\\Test.php';

        try {
            file_put_contents($path, '<?php');

            $finder = new PhpFileFinder();

            $this->assertSame(
                [$path],
                $finder->find($directory)
            );
        } finally {
            unlink($path);
            rmdir($directory);
        }
    }
}
