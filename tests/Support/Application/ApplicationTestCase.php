<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support\Application;

use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Storage\LocalStorage;
use ImageDock\Tests\Fixtures\Core\InMemoryStorage;
use ImageDock\Tests\Support\BaseTestCase;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\EventDispatcher\EventDispatcherInterface;
use Random\RandomException;

/**
 * Base test case for ImageDock application tests.
 *
 * Provides reusable helpers for application configuration,
 * temporary storage, and mocked variant generators.
 */
abstract class ApplicationTestCase extends BaseTestCase
{
    /**
     * Create an application with a configured thumbnail variant.
     *
     * @param ApplicationConfig $config The application configuration.
     * @param int $maxWidth The maximum thumbnail width.
     * @param int $maxHeight The maximum thumbnail height.
     * @param EventDispatcherInterface|null $eventDispatcher The optional
     *     event dispatcher used by the application.
     *
     * @return ImageDockApplication The configured application.
     */
    protected function createApplicationWithThumbnail(
        ApplicationConfig $config,
        int $maxWidth = 120,
        int $maxHeight = 120,
        ?EventDispatcherInterface $eventDispatcher = null,
    ): ImageDockApplication {
        return ImageDockApplication::fromConfig(
            config: $config,
            variantDefinitions: [
                'thumbnail' => new VariantDefinition(
                    maxWidth: $maxWidth,
                    maxHeight: $maxHeight,
                ),
            ],
            eventDispatcher: $eventDispatcher,
        );
    }

    /**
     * Create an application configuration with temporary local storage.
     *
     * @param string $engine The configured image engine name.
     * @param string $originalsDirectory The originals directory name.
     * @param string $variantsDirectory The variants directory name.
     *
     * @return ApplicationConfig The application configuration.
     *
     * @throws RandomException If a temporary storage path cannot be generated.
     */
    protected function createApplicationConfig(
        string $engine = 'gd',
        string $originalsDirectory = 'originals',
        string $variantsDirectory = 'variants',
    ): ApplicationConfig {
        return new ApplicationConfig(
            storageRoot: $this->newStorageRootPath(),
            originalsDirectory: $originalsDirectory,
            variantsDirectory: $variantsDirectory,
            engine: $engine,
        );
    }

    /**
     * Create an application using in-memory storage.
     *
     * @param array<int|string, VariantGeneratorInterface> $variantGenerators
     *     Optional generators indexed by their variant names.
     *
     * @return ImageDockApplication The configured application.
     */
    protected function createInMemoryApplication(
        array $variantGenerators = [],
    ): ImageDockApplication {
        return ImageDockApplication::withStorage(
            storage: new InMemoryStorage(),
            variantGenerators: $variantGenerators,
        );
    }

    /**
     * Create a local storage adapter with a temporary storage root.
     *
     * @return LocalStorage The configured storage adapter.
     *
     * @throws RandomException If a temporary storage path cannot be generated.
     */
    protected function createLocalStorage(): LocalStorage
    {
        return new LocalStorage($this->newStorageRootPath());
    }

    /**
     * Create a variant generator that must not be executed.
     *
     * @return VariantGeneratorInterface&MockObject The mocked generator.
     *
     * @throws Exception If the mock cannot be created.
     */
    protected function createUnusedVariantGenerator(): VariantGeneratorInterface&MockObject
    {
        $generator = $this->createMock(VariantGeneratorInterface::class);

        $generator->expects($this->never())
            ->method('generate');

        return $generator;
    }

    /**
     * Create a variant generator expected to generate an image once.
     *
     * @param StoredImage $result The generated image to return.
     *
     * @return VariantGeneratorInterface&MockObject The mocked generator.
     *
     * @throws Exception If the mock cannot be created.
     */
    protected function createSuccessfulVariantGenerator(
        StoredImage $result,
    ): VariantGeneratorInterface&MockObject {
        $generator = $this->createMock(VariantGeneratorInterface::class);

        $generator->expects($this->once())
            ->method('generate')
            ->willReturn($result);

        return $generator;
    }
}
