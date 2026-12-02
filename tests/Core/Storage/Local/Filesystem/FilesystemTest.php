<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local\Filesystem;

use ErrorException;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Storage\Local\Filesystem\Filesystem;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandle;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleFactory;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleFactoryInterface;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleInterface;
use ImageDock\Tests\Support\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\Engine;
use Random\Engine\Mt19937;
use Random\RandomException;
use Random\Randomizer;
use Symfony\Component\Filesystem\Exception\IOException;
use Throwable;

final class FilesystemTest extends BaseTestCase
{
    private Filesystem $filesystem;

    private string $root;

    /**
     * @throws RandomException
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->filesystem = new Filesystem();
        $this->root = $this->newStorageRootPath();
    }

    public function testReadsCompleteFileContents(): void
    {
        $this->createRoot();

        $bytes = "\x00\x01\xFF\x80ImageDock";
        $path = $this->createFile('image.bin', $bytes);

        $this->assertSame(
            $bytes,
            $this->filesystem->read($path),
        );
    }

    public function testReadsEmptyFile(): void
    {
        $this->createRoot();

        $path = $this->createFile('empty.bin', '');

        $this->assertSame('', $this->filesystem->read($path));
    }

    /**
     * @throws Throwable
     */
    public function testWritesNewFile(): void
    {
        $this->createRoot();

        $path = $this->path($this->root, 'image.bin');
        $bytes = "\x00\x01\xFF\x80ImageDock";

        $this->filesystem->write($path, $bytes, false);

        $this->assertSame($bytes, file_get_contents($path));
    }

    /**
     * @throws Throwable
     */
    public function testReplacesExistingFileWhenAllowed(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        $this->filesystem->write($path, 'replacement', true);

        $this->assertSame('replacement', file_get_contents($path));
    }

    /**
     * @throws Throwable
     */
    public function testPreservesExistingFileWhenReplacementIsForbidden(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        try {
            $this->filesystem->write($path, 'replacement', false);

            $this->fail('Expected file publication to fail.');
        } catch (FilesystemException $exception) {
            $this->assertSame('original', file_get_contents($path));

            $this->assertInstanceOf(
                ErrorException::class,
                $exception->getPrevious(),
            );
        }
    }

    /**
     * @throws Throwable
     */
    public function testRemovesTemporaryFileAfterPublicationFailure(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        try {
            $this->filesystem->write($path, 'replacement', false);

            $this->fail('Expected file publication to fail.');
        } catch (FilesystemException) {
            $this->assertSame(
                ['.', '..', 'image.bin'],
                scandir($this->root),
            );
        }
    }

    public function testCreatesMissingParentDirectories(): void
    {
        $path = $this->path(
            $this->root,
            'originals',
            'nested',
        );

        $this->filesystem->ensureDirectory($path);

        $this->assertDirectoryExists($path);
    }

    public function testPreservesExistingDirectoryAndItsContents(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        $this->filesystem->ensureDirectory($this->root);

        $this->assertDirectoryExists($this->root);
        $this->assertSame('original', file_get_contents($path));
    }

    public function testRejectsDirectoryCreationWhenPathIsBlocked(): void
    {
        $this->createRoot();

        $path = $this->createFile('blocked', 'original');

        try {
            $this->filesystem->ensureDirectory(
                $this->path($path, 'nested'),
            );

            $this->fail('Expected directory creation to fail.');
        } catch (FilesystemException $exception) {
            $this->assertSame('original', file_get_contents($path));

            $this->assertInstanceOf(
                IOException::class,
                $exception->getPrevious(),
            );
        }
    }

    public function testMovesExistingFile(): void
    {
        $this->createRoot();

        $source = $this->createFile('source.bin', 'original');
        $destination = $this->path($this->root, 'destination.bin');

        $this->filesystem->move($source, $destination);

        $this->assertFileDoesNotExist($source);
        $this->assertSame('original', file_get_contents($destination));
    }

    public function testPreservesSourceWhenMoveFails(): void
    {
        $this->createRoot();

        $source = $this->createFile('source.bin', 'original');
        $destination = $this->path(
            $this->root,
            'missing',
            'destination.bin',
        );

        try {
            $this->filesystem->move($source, $destination);

            $this->fail('Expected file movement to fail.');
        } catch (FilesystemException) {
            $this->assertSame('original', file_get_contents($source));
            $this->assertFileDoesNotExist($destination);
        }
    }

    public function testRejectsMoveOverExistingDestination(): void
    {
        $this->createRoot();

        $source = $this->createFile('source.bin', 'original');
        $destination = $this->createFile('destination.bin', 'previous');

        try {
            $this->filesystem->move($source, $destination);

            $this->fail('Expected file movement to fail.');
        } catch (FilesystemException) {
            $this->assertSame(
                'original',
                file_get_contents($source),
            );

            $this->assertSame(
                'previous',
                file_get_contents($destination),
            );
        }
    }

    public function testDeletesExistingFile(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        $this->filesystem->delete($path);

        $this->assertFileDoesNotExist($path);
        $this->assertDirectoryExists($this->root);
    }

    public function testRejectsDeletingDirectoryAndPreservesItsContents(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        try {
            $this->filesystem->delete($this->root);

            $this->fail('Expected directory deletion to fail.');
        } catch (FilesystemException) {
            $this->assertDirectoryExists($this->root);
            $this->assertSame('original', file_get_contents($path));
        }
    }

    public function testPreservesUnderlyingReadException(): void
    {
        $this->createRoot();

        $path = $this->path($this->root, 'missing.bin');

        try {
            $this->filesystem->read($path);

            $this->fail('Expected file reading to fail.');
        } catch (FilesystemException $exception) {
            $this->assertInstanceOf(
                IOException::class,
                $exception->getPrevious(),
            );
        }
    }

    /**
     * @throws Throwable
     */
    public function testRestoresErrorHandlerAfterPublicationFailure(): void
    {
        $this->createRoot();

        $path = $this->createFile('image.bin', 'original');

        $handler = static function (): bool {
            return true;
        };

        set_error_handler($handler);

        try {
            try {
                $this->filesystem->write($path, 'replacement', false);

                $this->fail('Expected file publication to fail.');
            } catch (FilesystemException $exception) {
                $this->assertInstanceOf(
                    ErrorException::class,
                    $exception->getPrevious(),
                );
            }

            $currentHandler = set_error_handler($handler);

            try {
                $this->assertSame($handler, $currentHandler);
            } finally {
                restore_error_handler();
            }
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @throws RandomException
     * @throws Throwable
     */
    public function testPreservesExistingTemporaryFileOnCollision(): void
    {
        $this->createRoot();

        $seed = 42;

        $randomizer = new Randomizer(new Mt19937($seed));

        $temporaryName = '.'
            . bin2hex($randomizer->getBytes(16))
            . '.tmp';

        $temporaryPath = $this->createFile(
            $temporaryName,
            'protected content',
        );

        $filesystem = new Filesystem(
            randomizer: new Randomizer(new Mt19937($seed)),
        );

        $destination = $this->path($this->root, 'image.bin');

        try {
            $filesystem->write($destination, 'new content', false);

            $this->fail('Expected temporary file creation to fail.');
        } catch (FilesystemException) {
            $this->assertFileDoesNotExist($destination);
        } finally {
            $this->assertFileExists($temporaryPath);

            $this->assertSame(
                'protected content',
                file_get_contents($temporaryPath),
            );
        }
    }

    /**
     * @throws Throwable
     */
    public function testWritesFilesWithOwnerOnlyPermissions(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped(
                'Unix file permissions are not supported on Windows.',
            );
        }

        $this->createRoot();

        $path = $this->path($this->root, 'image.bin');

        $previousUmask = umask(0022);

        try {
            $this->filesystem->write($path, 'content', false);

            clearstatcache(true, $path);

            $permissions = fileperms($path);

            $this->assertNotFalse($permissions);
            $this->assertSame(0600, $permissions & 0777);
            $this->assertSame(0022, umask());
        } finally {
            umask($previousUmask);
        }
    }

    /**
     * @throws Throwable
     */
    public function testWrapsRandomGenerationFailure(): void
    {
        $this->createRoot();

        $failure = new RandomException(
            'Random generation failed.',
        );

        $engine = $this->createStub(Engine::class);

        $engine->method('generate')
            ->willThrowException($failure);

        $filesystem = new Filesystem(
            randomizer: new Randomizer($engine),
        );

        $path = $this->path($this->root, 'image.bin');

        try {
            $filesystem->write($path, 'content', false);

            $this->fail('Expected random generation to fail.');
        } catch (FilesystemException $exception) {
            $this->assertSame(
                $failure,
                $exception->getPrevious(),
            );

            $this->assertFileDoesNotExist($path);

            $this->assertSame(
                ['.', '..'],
                scandir($this->root),
            );
        }
    }

    /**
     * @throws Throwable
     */
    public function testUsesInjectedFileHandleFactory(): void
    {
        $this->createRoot();

        $path = $this->path($this->root, 'image.png');
        $bytes = 'ImageDock';

        $factory = $this->createMock(
            FileHandleFactoryInterface::class,
        );

        $factory->expects($this->once())
            ->method('create')
            ->willReturnCallback(
                (new FileHandleFactory())->create(...),
            );

        $filesystem = new Filesystem(
            fileHandleFactory: $factory,
        );

        $filesystem->write($path, $bytes, false);

        $this->assertSame(
            $bytes,
            file_get_contents($path),
        );
    }

    public function testCreatesDirectoriesWithOwnerOnlyPermissions(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped(
                'POSIX directory permissions are not supported on Windows.',
            );
        }

        $this->createRoot();

        $parent = $this->path($this->root, 'parent');
        $child = $this->path($parent, 'child');

        $previousUmask = umask(0022);

        try {
            $this->filesystem->ensureDirectory($child);

            clearstatcache();

            $this->assertDirectoryExists($parent);
            $this->assertDirectoryExists($child);

            $parentPermissions = fileperms($parent);
            $childPermissions = fileperms($child);

            $this->assertNotFalse($parentPermissions);
            $this->assertNotFalse($childPermissions);

            $this->assertSame(0700, $parentPermissions & 0777);
            $this->assertSame(0700, $childPermissions & 0777);
        } finally {
            umask($previousUmask);
        }
    }

    public function testDetectsExistingFile(): void
    {
        $this->createRoot();

        $path = $this->createFile('original.bin', 'original');

        $this->assertTrue($this->filesystem->exists($path));
    }

    public function testDetectsMissingEntry(): void
    {
        $this->createRoot();

        $path = $this->path($this->root, 'missing.bin');

        $this->assertFalse($this->filesystem->exists($path));
    }

    public function testDetectsExistingDirectory(): void
    {
        $this->createRoot();

        $this->assertTrue(
            $this->filesystem->exists($this->root),
        );
    }

    public function testPreservesUnderlyingExistenceException(): void
    {
        $path = str_repeat('a', PHP_MAXPATHLEN);

        try {
            $this->filesystem->exists($path);

            $this->fail('Expected existence check to fail.');
        } catch (FilesystemException $exception) {
            $this->assertInstanceOf(
                IOException::class,
                $exception->getPrevious(),
            );
        }
    }

    #[DataProvider('symbolicLinkDestinationProvider')]
    public function testDetectsExistingSymbolicLink(
        bool $targetExists,
    ): void {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped(
                'Symbolic link creation may require privileges on Windows.',
            );
        }

        $this->createRoot();

        $target = $targetExists
            ? $this->createFile('target.bin', 'original')
            : $this->path($this->root, 'missing.bin');

        $path = $this->path($this->root, 'link.bin');

        $this->assertTrue(symlink($target, $path));

        $this->assertTrue($this->filesystem->exists($path));
    }

    /**
     * @param 'read_missing'|'read_directory'|'move_missing'|'delete_missing' $scenario
     */
    #[DataProvider('filesystemFailureProvider')]
    public function testReportsFilesystemFailure(string $scenario): void
    {
        $this->createRoot();

        $missing = $this->path($this->root, 'missing.bin');
        $destination = $this->path($this->root, 'destination.bin');

        $this->expectException(FilesystemException::class);

        match ($scenario) {
            'read_missing' => $this->filesystem->read($missing),
            'read_directory' => $this->filesystem->read($this->root),
            'move_missing' => $this->filesystem->move(
                $missing,
                $destination,
            ),
            'delete_missing' => $this->filesystem->delete($missing),
        };
    }

    /**
     * Provide filesystem operations expected to fail.
     *
     * @return array<string, array{
     *     'read_missing'|'read_directory'|'move_missing'|'delete_missing'
     * }>
     */
    public static function filesystemFailureProvider(): array
    {
        return [
            'reading a missing file' => ['read_missing'],
            'reading a directory' => ['read_directory'],
            'moving a missing file' => ['move_missing'],
            'deleting a missing file' => ['delete_missing'],
        ];
    }

    /**
     * @throws Throwable
     */
    public function testCleansUpWhenFileHandleFactoryFails(): void
    {
        $this->createRoot();

        $path = $this->path($this->root, 'image.png');
        $resource = null;

        $failure = new FilesystemException(
            'Simulated file handle factory failure.',
        );

        $factory = $this->createMock(
            FileHandleFactoryInterface::class,
        );

        $factory->expects($this->once())
            ->method('create')
            ->willReturnCallback(
                static function (mixed $handle) use (
                    &$resource,
                    $failure,
                ): never {
                    $resource = $handle;

                    throw $failure;
                },
            );

        $filesystem = new Filesystem(
            fileHandleFactory: $factory,
        );

        try {
            try {
                $filesystem->write($path, 'ImageDock', false);

                $this->fail('Expected file handle creation to fail.');
            } catch (FilesystemException $exception) {
                $this->assertSame($failure, $exception);
            }

            $this->assertFileDoesNotExist($path);
            $this->assertFalse(is_resource($resource));

            $this->assertSame(
                ['.', '..'],
                scandir($this->root),
            );
        } finally {
            if (is_resource($resource)) {
                fclose($resource);
            }
        }
    }

    public function testPreservesUnderlyingDeletionException(): void
    {
        $this->createRoot();

        $path = $this->path($this->root, 'missing.bin');

        try {
            $this->filesystem->delete($path);

            $this->fail('Expected file deletion to fail.');
        } catch (FilesystemException $exception) {
            $this->assertInstanceOf(
                ErrorException::class,
                $exception->getPrevious(),
            );
        }
    }

    /**
     * @throws Throwable
     */
    public function testRemovesDanglingTemporarySymbolicLink(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped(
                'Symbolic link creation may require privileges on Windows.',
            );
        }

        $this->createRoot();

        $seed = 42;
        $randomizer = new Randomizer(new Mt19937($seed));

        $temporaryPath = $this->path(
            $this->root,
            '.' . bin2hex($randomizer->getBytes(16)) . '.tmp',
        );

        $missingTarget = $this->path($this->root, 'missing.bin');
        $destination = $this->path($this->root, 'image.png');

        $failure = new FilesystemException(
            'Simulated file handle factory failure.',
        );

        $factory = $this->createMock(
            FileHandleFactoryInterface::class,
        );

        $factory->expects($this->once())
            ->method('create')
            ->willReturnCallback(
                function (mixed $resource) use (
                    $temporaryPath,
                    $missingTarget,
                    $failure,
                ): never {
                    $this->assertTrue(fclose($resource));
                    $this->assertTrue(unlink($temporaryPath));

                    $this->assertTrue(
                        symlink($missingTarget, $temporaryPath),
                    );

                    throw $failure;
                },
            );

        $filesystem = new Filesystem(
            randomizer: new Randomizer(new Mt19937($seed)),
            fileHandleFactory: $factory,
        );

        try {
            $filesystem->write($destination, 'ImageDock', false);

            $this->fail('Expected file handle creation to fail.');
        } catch (FilesystemException $exception) {
            $this->assertSame($failure, $exception);
        }

        clearstatcache(true, $temporaryPath);

        $this->assertFileDoesNotExist($destination);
        $this->assertFileDoesNotExist($missingTarget);
        $this->assertFalse(is_link($temporaryPath));

        $this->assertSame(
            ['.', '..'],
            scandir($this->root),
        );
    }

    /**
     * @throws Throwable
     */
    public function testPreservesPrimaryFailureWhenCleanupFails(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped(
                'Unix directory permissions are required.',
            );
        }

        $this->createRoot();

        $path = $this->path($this->root, 'image.png');

        $seed = 42;
        $randomizer = new Randomizer(new Mt19937($seed));

        $temporaryPath = $this->path(
            $this->root,
            '.' . bin2hex($randomizer->getBytes(16)) . '.tmp',
        );

        $failure = new FilesystemException(
            'Simulated file handle factory failure.',
        );

        $factory = $this->createMock(
            FileHandleFactoryInterface::class,
        );

        $factory->expects($this->once())
            ->method('create')
            ->willReturnCallback(
                function (mixed $resource) use ($failure): never {
                    $this->assertTrue(fclose($resource));
                    $this->assertTrue(chmod($this->root, 0500));

                    clearstatcache(true, $this->root);

                    if (is_writable($this->root)) {
                        $this->markTestSkipped(
                            'The filesystem does not enforce directory permissions.',
                        );
                    }

                    throw $failure;
                },
            );

        $filesystem = new Filesystem(
            randomizer: new Randomizer(new Mt19937($seed)),
            fileHandleFactory: $factory,
        );

        try {
            try {
                $filesystem->write($path, 'ImageDock', false);

                $this->fail('Expected file handle creation to fail.');
            } catch (FilesystemException $exception) {
                $this->assertSame($failure, $exception);
            }

            clearstatcache(true, $temporaryPath);

            $this->assertFileDoesNotExist($path);
            $this->assertFileExists($temporaryPath);
        } finally {
            chmod($this->root, 0700);
        }
    }

    public function testPreservesUnderlyingMoveException(): void
    {
        $this->createRoot();

        $source = $this->path($this->root, 'missing.bin');
        $destination = $this->path($this->root, 'destination.bin');

        try {
            $this->filesystem->move($source, $destination);

            $this->fail('Expected file movement to fail.');
        } catch (FilesystemException $exception) {
            $this->assertInstanceOf(
                ErrorException::class,
                $exception->getPrevious(),
            );
        }
    }

    public function testRejectsMoveOverExistingDirectory(): void
    {
        $this->createRoot();

        $source = $this->createFile('source.bin', 'original');
        $destination = $this->path($this->root, 'destination');

        $this->assertTrue(mkdir($destination, 0700));

        $protectedFile = $this->path($destination, 'protected.bin');

        $this->assertSame(
            9,
            file_put_contents($protectedFile, 'protected'),
        );

        try {
            $this->filesystem->move($source, $destination);

            $this->fail('Expected file movement to fail.');
        } catch (FilesystemException) {
            $this->assertSame(
                'original',
                file_get_contents($source),
            );

            $this->assertDirectoryExists($destination);

            $this->assertSame(
                'protected',
                file_get_contents($protectedFile),
            );
        }
    }

    #[DataProvider('symbolicLinkDestinationProvider')]
    public function testRejectsMoveOverSymbolicLink(
        bool $targetExists,
    ): void {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped(
                'Symbolic link creation may require privileges on Windows.',
            );
        }

        $this->createRoot();

        $source = $this->createFile('source.bin', 'original');
        $destination = $this->path($this->root, 'destination.bin');

        $target = $targetExists
            ? $this->createFile('target.bin', 'protected')
            : $this->path($this->root, 'missing.bin');

        $this->assertTrue(symlink($target, $destination));

        try {
            $this->filesystem->move($source, $destination);

            $this->fail('Expected file movement to fail.');
        } catch (FilesystemException) {
            clearstatcache(true, $destination);

            $this->assertSame(
                'original',
                file_get_contents($source),
            );

            $this->assertTrue(is_link($destination));
            $this->assertSame($target, readlink($destination));

            if ($targetExists) {
                $this->assertSame(
                    'protected',
                    file_get_contents($target),
                );
            } else {
                $this->assertFileDoesNotExist($target);
            }
        }
    }

    /**
     * @param 'write'|'flush'|'close' $stage The primary failing operation.
     * @param bool $alsoFailsOnClose Whether closing also fails.
     * @throws Throwable
     */
    #[DataProvider('writeFailureProvider')]
    public function testPreservesExistingFileAfterHandleFailure(
        string $stage,
        bool $alsoFailsOnClose,
    ): void {
        $this->createRoot();

        $path = $this->createFile('image.png', 'Original');
        $failure = new FilesystemException("Simulated $stage failure.");
        $closeFailure = $alsoFailsOnClose
            ? new FilesystemException('Simulated close failure.')
            : null;

        $factory = $this->createFailingHandleFactory(
            $stage,
            $failure,
            $closeFailure,
        );

        $filesystem = new Filesystem(fileHandleFactory: $factory);

        try {
            $filesystem->write($path, 'Replacement', true);

            $this->fail('Expected the file handle operation to fail.');
        } catch (FilesystemException $exception) {
            $this->assertSame(
                $failure,
                $stage === 'close' ? $exception : $exception->getPrevious(),
            );
        }

        $this->assertSame('Original', file_get_contents($path));
        $this->assertSame(['.', '..', 'image.png'], scandir($this->root));
    }

    /**
     * @return array<string, array{'write'|'flush'|'close', bool}>
     */
    public static function writeFailureProvider(): array
    {
        return [
            'write failure' => ['write', false],
            'flush failure' => ['flush', false],
            'close failure' => ['close', false],
            'write and close failures' => ['write', true],
            'flush and close failures' => ['flush', true],
        ];
    }

    /**
     * @param 'isFile'|'isDirectory'|'isSymbolicLink' $method
     * @param string $type
     * @param bool $expected
     */
    #[DataProvider('filesystemEntryProvider')]
    public function testClassifiesFilesystemEntry(
        string $method,
        string $type,
        bool $expected,
    ): void {
        $path = $this->createFilesystemEntry($type);

        $actual = match ($method) {
            'isFile' => $this->filesystem->isFile($path),
            'isDirectory' => $this->filesystem->isDirectory($path),
            'isSymbolicLink' => $this->filesystem->isSymbolicLink($path),
        };

        $this->assertSame($expected, $actual);
    }

    /**
     * @return array<string, array{'isFile'|'isDirectory'|'isSymbolicLink', string, bool}>
     */
    public static function filesystemEntryProvider(): array
    {
        $entries = [
            'file' => [true, false, false],
            'empty_file' => [true, false, false],
            'directory' => [false, true, false],
            'missing' => [false, false, false],
            'file_link' => [false, false, true],
            'directory_link' => [false, false, true],
            'dangling_link' => [false, false, true],
            'hidden_file' => [true, false, false],
        ];

        $cases = [];

        foreach ($entries as $type => [$file, $directory, $link]) {
            $cases["isFile: $type"] = ['isFile', $type, $file];
            $cases["isDirectory: $type"] = ['isDirectory', $type, $directory];
            $cases["isSymbolicLink: $type"] = ['isSymbolicLink', $type, $link];
        }

        return $cases;
    }

    public function testListsDirectoryEntries(): void
    {
        $this->createRoot();
        $this->createFile('z.bin', 'Z');
        $this->createFile('a.bin', 'A');
        $this->createFile('.temporary', 'Temporary');
        $this->assertTrue(mkdir($this->path($this->root, 'nested'), 0700));

        $this->assertSame(
            ['.temporary', 'a.bin', 'nested', 'z.bin'],
            $this->filesystem->listEntries($this->root),
        );
    }

    public function testListsEmptyDirectory(): void
    {
        $this->createRoot();

        $this->assertSame([], $this->filesystem->listEntries($this->root));
    }

    #[DataProvider('invalidDirectoryProvider')]
    public function testRejectsListingInvalidDirectory(string $type): void
    {
        $path = $this->createFilesystemEntry($type);

        $this->expectException(FilesystemException::class);

        $this->filesystem->listEntries($path);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidDirectoryProvider(): array
    {
        return [
            'missing entry' => ['missing'],
            'regular file' => ['file'],
            'symbolic link to directory' => ['directory_link'],
        ];
    }

    public function testRemovesEmptyDirectory(): void
    {
        $path = $this->createFilesystemEntry('directory');

        $this->filesystem->removeDirectory($path);

        $this->assertDirectoryDoesNotExist($path);
        $this->assertDirectoryExists($this->root);
    }

    public function testRejectsRemovingNonEmptyDirectory(): void
    {
        $this->createRoot();
        $path = $this->createFile('protected.bin', 'protected');

        try {
            $this->filesystem->removeDirectory($this->root);
            $this->fail('Expected directory removal to fail.');
        } catch (FilesystemException) {
            $this->assertDirectoryExists($this->root);
            $this->assertSame('protected', file_get_contents($path));
        }
    }

    public function testRejectsRemovingMissingDirectory(): void
    {
        $path = $this->createFilesystemEntry('missing');

        $this->expectException(FilesystemException::class);

        $this->filesystem->removeDirectory($path);
    }

    public function testRejectsRemovingRegularFileAsDirectory(): void
    {
        $path = $this->createFilesystemEntry('file');

        try {
            $this->filesystem->removeDirectory($path);
            $this->fail('Expected directory removal to fail.');
        } catch (FilesystemException) {
            $this->assertSame('ImageDock', file_get_contents($path));
        }
    }

    public function testRejectsRemovingSymbolicLinkAsDirectory(): void
    {
        $path = $this->createFilesystemEntry('directory_link');
        $target = $this->path($this->root, 'target');

        try {
            $this->filesystem->removeDirectory($path);
            $this->fail('Expected directory removal to fail.');
        } catch (FilesystemException) {
            $this->assertTrue(is_link($path));
            $this->assertDirectoryExists($target);
            $this->assertSame($target, readlink($path));
        }
    }

    /**
     * Create a filesystem entry for classification tests.
     */
    private function createFilesystemEntry(string $type): string
    {
        $this->createRoot();
        $path = $this->path($this->root, 'entry');

        switch ($type) {
            case 'file':
                return $this->createFile('entry', 'ImageDock');
            case 'empty_file':
                return $this->createFile('entry', '');
            case 'hidden_file':
                return $this->createFile('.entry', 'ImageDock');
            case 'directory':
                $this->assertTrue(mkdir($path, 0700));

                return $path;
            case 'missing':
                return $path;
            case 'file_link':
            case 'directory_link':
            case 'dangling_link':
                if (DIRECTORY_SEPARATOR === '\\') {
                    $this->markTestSkipped(
                        'Symbolic link creation may require privileges on Windows.',
                    );
                }

                $target = $this->path($this->root, 'target');

                if ($type === 'file_link') {
                    $target = $this->createFile('target', 'ImageDock');
                } elseif ($type === 'directory_link') {
                    $this->assertTrue(mkdir($target, 0700));
                }

                $this->assertTrue(symlink($target, $path));

                return $path;
            default:
                $this->fail("Unsupported filesystem entry type: $type");
        }
    }

    /**
     * Create a factory that delegates successful operations to a real handle.
     *
     * @param 'write'|'flush'|'close' $stage The primary failing operation.
     * @param FilesystemException $failure The primary failure.
     * @param FilesystemException|null $closeFailure An optional secondary failure.
     */
    private function createFailingHandleFactory(
        string $stage,
        FilesystemException $failure,
        ?FilesystemException $closeFailure,
    ): FileHandleFactoryInterface {
        $handle = $this->createMock(FileHandleInterface::class);
        $factory = $this->createMock(FileHandleFactoryInterface::class);

        $factory->expects($this->once())
            ->method('create')
            ->willReturnCallback(
                function (mixed $resource) use (
                    $handle,
                    $stage,
                    $failure,
                    $closeFailure,
                ): FileHandleInterface {
                    $nativeHandle = new FileHandle($resource);

                    $write = $handle->expects($this->once())
                        ->method('write')
                        ->with('Replacement');

                    if ($stage === 'write') {
                        $write->willThrowException($failure);
                        $handle->expects($this->never())->method('flush');
                    } else {
                        $write->willReturnCallback($nativeHandle->write(...));

                        $flush = $handle->expects($this->once())->method('flush');

                        if ($stage === 'flush') {
                            $flush->willThrowException($failure);
                        } else {
                            $flush->willReturnCallback($nativeHandle->flush(...));
                        }
                    }

                    $handle->expects($this->once())
                        ->method('close')
                        ->willReturnCallback(
                            static function () use (
                                $nativeHandle,
                                $stage,
                                $failure,
                                $closeFailure,
                            ): void {
                                $nativeHandle->close();

                                $exception = $stage === 'close'
                                    ? $failure
                                    : $closeFailure;

                                if ($exception !== null) {
                                    throw $exception;
                                }
                            },
                        );

                    return $handle;
                },
            );

        return $factory;
    }

    /**
     * Create the temporary filesystem root.
     */
    private function createRoot(): void
    {
        $this->assertTrue(mkdir($this->root, 0700, true));
    }

    /**
     * Create a test file and return its path.
     *
     * @param string $name The file name relative to the temporary root.
     * @param string $bytes The file contents.
     *
     * @return string The path of the created file.
     */
    private function createFile(string $name, string $bytes): string
    {
        $path = $this->path($this->root, $name);

        $this->assertSame(
            strlen($bytes),
            file_put_contents($path, $bytes),
        );

        return $path;
    }

    /**
     * Provide existing and dangling symbolic link destinations.
     *
     * @return array<string, array{bool}>
     */
    public static function symbolicLinkDestinationProvider(): array
    {
        return [
            'existing target' => [true],
            'missing target' => [false],
        ];
    }
}
