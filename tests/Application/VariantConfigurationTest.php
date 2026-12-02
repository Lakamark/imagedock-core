<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Tests\Support\Application\ApplicationTestCase;
use PHPUnit\Framework\MockObject\Exception;
use Random\RandomException;

final class VariantConfigurationTest extends ApplicationTestCase
{
    public function testReturnsEmptyListWhenNoVariantsAreConfigured(): void
    {
        $app = $this->createInMemoryApplication();

        $this->assertSame([], $app->getConfiguredVariantNames());
    }

    /**
     * @throws Exception
     */
    public function testReturnsConfiguredVariantNames(): void
    {
        $generator = $this->createUnusedVariantGenerator();

        $app = $this->createInMemoryApplication(
            variantGenerators: [
                'thumbnail' => $generator,
                'preview' => $generator,
                'banner' => $generator,
            ],
        );

        $this->assertSame(
            ['thumbnail', 'preview', 'banner'],
            $app->getConfiguredVariantNames(),
        );
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function testReturnsVariantNamesFromDefinitionsAndCustomGenerators(): void
    {
        $config = $this->createApplicationConfig();
        $generator = $this->createUnusedVariantGenerator();

        $app = ImageDockApplication::fromConfig(
            config: $config,
            variantGenerators: [
                'banner' => $generator,
            ],
            variantDefinitions: [
                'thumbnail' => new VariantDefinition(
                    maxWidth: 120,
                    maxHeight: 120,
                ),
                'preview' => new VariantDefinition(
                    maxWidth: 800,
                    maxHeight: 600,
                ),
            ],
        );

        $this->assertSame(
            ['banner', 'thumbnail', 'preview'],
            $app->getConfiguredVariantNames(),
        );
    }

    /**
     * @throws RandomException
     * @throws Exception
     */
    public function testReturnsUniqueVariantNames(): void
    {
        $config = $this->createApplicationConfig(engine: 'custom');
        $generator = $this->createUnusedVariantGenerator();

        $app = ImageDockApplication::fromConfig(
            config: $config,
            variantGenerators: [
                'thumbnail' => $generator,
            ],
            variantDefinitions: [
                'thumbnail' => new VariantDefinition(
                    maxWidth: 120,
                    maxHeight: 120,
                ),
            ],
        );

        $this->assertSame(
            ['thumbnail'],
            $app->getConfiguredVariantNames(),
        );
    }

    public function testReturnsNumericNamesAsStrings(): void
    {
        $generator = $this->createStub(
            VariantGeneratorInterface::class,
        );

        $app = $this->createInMemoryApplication(
            variantGenerators: [
                '123' => $generator,
                '456' => $generator,
            ],
        );

        $this->assertSame(
            ['123', '456'],
            $app->getConfiguredVariantNames(),
        );
    }
}
