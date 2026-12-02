<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local\Filesystem\Handle;

use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleFactory;
use ImageDock\Core\Storage\Local\Filesystem\Handle\FileHandleInterface;
use ImageDock\Tests\Support\BaseTestCase;

final class FileHandleFactoryTest extends BaseTestCase
{
    public function testCreatesFileHandleFromResource(): void
    {
        $resource = fopen('php://memory', 'w+b');

        $this->assertIsResource($resource);

        try {
            $factory = new FileHandleFactory();
            $handle = $factory->create($resource);

            $this->assertInstanceOf(
                FileHandleInterface::class,
                $handle,
            );

            $handle->write('ImageDock');
            $handle->flush();

            rewind($resource);

            $this->assertSame(
                'ImageDock',
                stream_get_contents($resource),
            );
        } finally {
            fclose($resource);
        }
    }
}
