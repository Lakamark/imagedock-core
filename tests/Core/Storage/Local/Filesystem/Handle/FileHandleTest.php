<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local\Filesystem\Handle;

use ErrorException;
use ImageDock\Core\Exception\Storage\FilesystemException;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandle;
use ImageDock\Tests\Support\BaseTestCase;
use ImageDock\Tests\Support\Streams\FailingFlushStream;
use Random\RandomException;

final class FileHandleTest extends BaseTestCase
{
    public function testWritesCompleteContents(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        try {
            $handle = new FileHandle($resource);

            $bytes = "\x00\x01\xFF\x80ImageDock";

            $handle->write($bytes);

            $this->assertTrue(rewind($resource));

            $this->assertSame(
                $bytes,
                stream_get_contents($resource),
            );
        } finally {
            fclose($resource);
        }
    }

    public function testWritesEmptyContents(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        try {
            $handle = new FileHandle($resource);

            $handle->write('');

            $this->assertTrue(rewind($resource));

            $this->assertSame(
                '',
                stream_get_contents($resource),
            );
        } finally {
            fclose($resource);
        }
    }

    /**
     * @throws RandomException
     */
    public function testRejectsWritingToReadOnlyFile(): void
    {
        $path = $this->newStorageRootPath();

        $this->assertSame(8, file_put_contents($path, 'original'));

        $resource = fopen($path, 'rb');

        $this->assertIsResource($resource);

        try {
            $handle = new FileHandle($resource);

            try {
                $handle->write('replacement');

                $this->fail('Expected file writing to fail.');
            } catch (FilesystemException $exception) {
                $previous = $exception->getPrevious();

                $this->assertInstanceOf(
                    ErrorException::class,
                    $previous,
                );

                $this->assertContains(
                    $previous->getSeverity(),
                    [E_NOTICE, E_WARNING],
                );

                $this->assertSame(
                    'original',
                    file_get_contents($path),
                );
            }
        } finally {
            fclose($resource);
        }
    }

    /**
     * @throws RandomException
     */
    public function testFlushesWrittenContents(): void
    {
        $path = $this->newStorageRootPath();
        $resource = fopen($path, 'w+b');

        $this->assertIsResource($resource);

        try {
            $handle = new FileHandle($resource);

            $handle->write('ImageDock');
            $handle->flush();

            $this->assertSame(
                'ImageDock',
                file_get_contents($path),
            );
        } finally {
            fclose($resource);
        }
    }

    public function testPreservesUnderlyingFlushException(): void
    {
        $scheme = 'imagedock-flush';

        FailingFlushStream::$emitWarning = true;

        $this->assertTrue(
            stream_wrapper_register($scheme, FailingFlushStream::class),
        );

        try {
            $resource = fopen($scheme . '://test', 'w+b');

            $this->assertIsResource($resource);

            try {
                $handle = new FileHandle($resource);

                try {
                    $handle->flush();

                    $this->fail('Expected flushing to fail.');
                } catch (FilesystemException $exception) {
                    $this->assertInstanceOf(
                        ErrorException::class,
                        $exception->getPrevious(),
                    );

                    $this->assertSame(
                        E_USER_WARNING,
                        $exception->getPrevious()->getSeverity(),
                    );
                }
            } finally {
                fclose($resource);
            }
        } finally {
            FailingFlushStream::$emitWarning = false;
            stream_wrapper_unregister($scheme);
        }
    }

    public function testRejectsFailedFlushWithoutUnderlyingException(): void
    {
        $scheme = 'imagedock-flush';

        if (in_array($scheme, stream_get_wrappers(), true)) {
            stream_wrapper_unregister($scheme);
        }

        $this->assertTrue(
            stream_wrapper_register($scheme, FailingFlushStream::class),
        );

        try {
            $resource = fopen($scheme . '://test', 'w+b');

            $this->assertIsResource($resource);

            try {
                $handle = new FileHandle($resource);

                try {
                    $handle->flush();

                    $this->fail('Expected flushing to fail.');
                } catch (FilesystemException $exception) {
                    $this->assertNull($exception->getPrevious());
                }
            } finally {
                fclose($resource);
            }
        } finally {
            stream_wrapper_unregister($scheme);
        }
    }

    public function testClosesUnderlyingResource(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);

        $handle->close();

        $this->assertFalse(
            is_resource($resource),
        );
    }

    public function testClosingAlreadyClosedResourceDoesNothing(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);

        $handle->close();
        $handle->close();

        $this->assertFalse(is_resource($resource));
    }

    public function testRejectsWritingAfterClose(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);
        $handle->close();

        $this->expectException(FilesystemException::class);

        $handle->write('ImageDock');
    }

    public function testRejectsFlushingAfterClose(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);
        $handle->close();

        $this->expectException(FilesystemException::class);

        $handle->flush();
    }

    public function testCanCloseAfterWriteFailure(): void
    {
        $resource = fopen('php://memory', 'r');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);

        try {
            $handle->write('ImageDock');

            $this->fail('Expected writing to fail.');
        } catch (FilesystemException) {
            // Expected write failure.
        }

        $handle->close();

        $this->assertFalse(is_resource($resource));
    }

    public function testCanFlushAfterWriteFailure(): void
    {
        $resource = fopen('php://memory', 'r');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);

        try {
            $handle->write('ImageDock');

            $this->fail('Expected writing to fail.');
        } catch (FilesystemException) {
            // Expected write failure.
        }

        $handle->flush();

        $this->assertTrue(is_resource($resource));

        $handle->close();
    }
    public function testRejectsMultipleOperationsAfterClose(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        $handle = new FileHandle($resource);
        $handle->close();

        $this->assertFalse(is_resource($resource));

        try {
            $handle->write('ImageDock');
            $this->fail('Expected writing to fail.');
        } catch (FilesystemException) {
            // Expected write failure.
        }

        try {
            $handle->flush();
            $this->fail('Expected flushing to fail.');
        } catch (FilesystemException) {
            // Expected flush failure.
        }

        $handle->close();
    }
}
