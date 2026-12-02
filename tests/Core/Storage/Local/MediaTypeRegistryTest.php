<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Core\Storage\Local\MediaTypeRegistry;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MediaTypeRegistryTest extends TestCase
{
    public function testRejectsMediaTypeWithoutSubtype(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MediaTypeRegistry(['png' => 'png']);
    }
}
