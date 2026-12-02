<?php

namespace ImageDock\Tests\Core\Storage\Naming;

use ImageDock\Core\DTO\Storage\Naming\DefaultFileNamer;
use ImageDock\Tests\Support\BaseTestCase;

class DefaultFileNamerTest extends BaseTestCase
{
    public function testOriginalUsesRecordIdAsFileName(): void
    {
        $namer = new DefaultFileNamer();

        $this->assertSame('abc123', $namer->nameOriginal('abc123'));
    }

    public function testVariantUsesVariantNameAsFileName(): void
    {
        $namer = new DefaultFileNamer();

        $this->assertSame('thumbnail', $namer->nameVariant('abc123', 'thumbnail'));
    }
}
