<?php

declare(strict_types=1);

namespace ImageDock\Tests\Variant;

use ImageDock\Core\Contracts\Engine\ImageEngineInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Variant\FitMode;
use ImageDock\Core\Variant\VariantGenerator;
use ImageDock\Tests\Support\BaseTestCase;

final class VariantGeneratorTest extends BaseTestCase
{
    public function testPassesVariantDefinitionToImageEngine(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(maxWidth: 120, maxHeight: 120, mode: FitMode::Contain);
        $generated = new StoredImage('thumbnail bytes', 'image/webp');

        $engine = $this->createMock(ImageEngineInterface::class);
        $engine->expects($this->once())
            ->method('transform')
            ->with($original, $definition)
            ->willReturn($generated);

        $generator = new VariantGenerator($definition, $engine);

        $this->assertSame($generated, $generator->generate($original));
    }
}
