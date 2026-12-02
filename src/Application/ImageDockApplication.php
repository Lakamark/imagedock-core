<?php

declare(strict_types=1);

namespace ImageDock\Core\Application;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Contracts\Engine\ImageEngineInterface;
use ImageDock\Core\Contracts\Storage\Naming\FileNamerInterface;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\Naming\DefaultFileNamer;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Engine\GDEngine;
use ImageDock\Core\Exception\Engine\UnknownEngineException;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalNotFoundException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Variant\UnconfiguredVariantException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantGenerationException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Core\ImageDockCore;
use ImageDock\Core\Storage\LocalStorage;
use ImageDock\Core\Variant\VariantGenerator;
use InvalidArgumentException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Random\RandomException;
use RuntimeException;

/**
 * Provides the public application API for storing, retrieving,
 * generating, listing, and deleting original images and named variants.
 *
 * The application coordinates the configured storage adapter,
 * variant generators, and event dispatcher.
 *
 * Variant generation requires a registered generator, while variant
 * retrieval and deletion are independent of generator configuration.
 *
 * Lifecycle events are dispatched synchronously after successful
 * storage, generation, and deletion operations.
 *
 * Exceptions thrown during event dispatch are propagated to the caller.
 * Completed storage operations are not rolled back when dispatch fails.
 *
 * Read-only operations do not dispatch lifecycle events.
 *
 * Use fromConfig() to create an application with local storage and
 * optional variant definitions, or withStorage() to provide a
 * custom storage implementation.
 *
 * Both factory methods accept an optional PSR-14 event dispatcher.
 */
#[PublicApi]
final readonly class ImageDockApplication
{
    /**
     * @var array<string, class-string<ImageEngineInterface>>
     */
    private const array BUILT_IN_ENGINES = [
        'gd' => GDEngine::class,
    ];

    /**
     * Create an application around an existing ImageDock Core instance.
     *
     * The supplied generators are registered by variant name and are
     * used when an operation requires variant generation.
     *
     * @param ImageDockCore $core The Core instance used to execute operations.
     * @param array<int|string, VariantGeneratorInterface> $variantGenerators
     *     Generators indexed by their variant names.
     */
    private function __construct(
        private ImageDockCore $core,
        private array $variantGenerators = [],
    ) {
    }

    /**
     * List the IDs of published originals in lexical order.
     *
     * No lifecycle event is dispatched.
     *
     * @return list<string> The original IDs, or an empty list if none are published.
     *
     * @throws UnsupportedOperationException If the storage does not support listing.
     * @throws OriginalReadException If the originals cannot be listed.
     */
    public function listOriginals(): array
    {
        return $this->core->listOriginals();
    }

    /**
     * List the names of published variants for an original in lexical order.
     *
     * The list includes stored variants whose generators are no longer configured.
     *
     *  No lifecycle event is dispatched.
     *
     * @param string $originalId The associated original image ID.
     * @return list<string> The variant names, or an empty list if none are
     *     published or the original is absent or pending deletion.
     *
     * @throws InvalidArgumentException If the original ID is invalid for the storage adapter.
     * @throws UnsupportedOperationException If the storage does not support listing.
     * @throws VariantReadException If the variants cannot be listed.
     */
    public function listVariants(string $originalId): array
    {
        return $this->core->listVariants($originalId);
    }

    /**
     * Create an application using a caller-provided storage adapter.
     *
     * The supplied storage adapter is passed to a new ImageDock Core
     * instance and shared by all application operations.
     *
     * @param StorageInterface $storage The storage implementation to use.
     * @param array<int|string, VariantGeneratorInterface> $variantGenerators
     *     Optional generators indexed by variant name.
     * @param EventDispatcherInterface|null $eventDispatcher
     *      The PSR-14 dispatcher used to publish lifecycle events.
     *      If null, a default dispatcher without registered listeners is used.
     *
     * @return self The configured application instance.
     */
    public static function withStorage(
        StorageInterface $storage,
        array $variantGenerators = [],
        ?EventDispatcherInterface $eventDispatcher = null,
    ): self {
        return new self(
            new ImageDockCore($storage, $eventDispatcher),
            $variantGenerators
        );
    }

    /**
     * Create an application using local storage and optional variant definitions.
     *
     * Variant generators explicitly supplied by the caller take precedence
     * over generators built from variant definitions with the same name.
     *
     * The configured image processing engine is resolved only when at least
     * one variant definition requires a generator.
     *
     * Storage directories and the file naming strategy are configured
     * through the supplied application settings.
     *
     * @param ApplicationConfig $config The application and local storage settings.
     * @param array<int|string, VariantGeneratorInterface> $variantGenerators
     *     Explicit generators indexed by variant name.
     * @param array<int|string, VariantDefinition> $variantDefinitions
     *     Definitions used to build generators when no explicit generator exists.
     * @param FileNamerInterface $fileNamer The naming strategy for stored files.
     * @param EventDispatcherInterface|null $eventDispatcher
     *      The PSR-14 dispatcher used to publish lifecycle events.
     *      If null, a default dispatcher without registered listeners is used.
     *
     * @return self The configured application instance.
     *
     * @throws UnknownEngineException If a required engine cannot be resolved.
     * @throws InvalidArgumentException If the local storage settings are invalid.
     */
    public static function fromConfig(
        ApplicationConfig $config,
        array $variantGenerators = [],
        array $variantDefinitions = [],
        FileNamerInterface $fileNamer = new DefaultFileNamer(),
        ?EventDispatcherInterface $eventDispatcher = null,
    ): self {
        $generators = self::buildVariantGenerators(
            $config->engine,
            $variantGenerators,
            $variantDefinitions,
        );

        $storage = new LocalStorage(
            root: $config->storageRoot,
            fileNamer: $fileNamer,
            originalsDirectory: $config->originalsDirectory,
            variantsDirectory: $config->variantsDirectory,
        );

        return self::withStorage(
            storage: $storage,
            variantGenerators: $generators,
            eventDispatcher: $eventDispatcher,
        );
    }

    /**
     * Retrieve an original image by its identifier.
     *
     * This operation only reads an existing original and does not
     * generate or modify image content.
     *
     * No lifecycle event is dispatched.
     *
     * @param string $id The identifier of the original image.
     *
     * @return StoredImage|null The stored original, or null if it does not exist.
     *
     * @throws OriginalReadException If the stored original cannot be read.
     */
    public function getOriginal(string $id): ?StoredImage
    {
        return $this->core->getOriginal($id);
    }

    /**
     * Delete an original and all its stored variants.
     *
     * An OriginalDeletedEvent is dispatched after successful deletion
     * of the original and its associated variants.
     *
     * Individual VariantDeletedEvent instances are not dispatched
     * for variants removed during cascade deletion.
     *
     * No lifecycle event is dispatched when deletion returns false.
     *
     * Exceptions thrown during event dispatch are propagated without
     * rolling back the completed deletion.
     *
     * @param string $id The identifier of the original image.
     *
     * @return bool True if deletion was completed, false if the original
     *     is absent and no deletion is pending.
     *
     * @throws UnsupportedOperationException If original deletion is not supported.
     * @throws OriginalDeletionException If deletion cannot be completed.
     */
    public function deleteOriginal(string $id): bool
    {
        return $this->core->deleteOriginal($id);
    }


    /**
     * Retrieve an existing named variant associated with an original image.
     *
     * This operation only reads the currently stored variant.
     * It does not invoke a generator or create a missing variant.
     *
     * Variant retrieval is independent of the configured generators.
     *
     * No lifecycle event is dispatched.
     *
     * @param string $originalId The identifier of the associated original image.
     * @param string $variantName The name identifying the variant.
     *
     * @return StoredImage|null The stored variant, or null if it does not exist.
     *
     * @throws VariantReadException If the stored variant cannot be read.
     */
    public function getVariant(string $originalId, string $variantName): ?StoredImage
    {
        return $this->core->getVariant($originalId, $variantName);
    }

    /**
     * Return the names of all registered variant generators.
     *
     * Names are returned in their registration order.
     * Numeric array keys are converted to strings.
     *
     * This operation does not access storage or execute generators.
     *
     * @return list<string> The registered variant names.
     */
    public function getConfiguredVariantNames(): array
    {
        return array_map('strval', array_keys($this->variantGenerators));
    }

    /**
     * Validate and store an original image from its raw bytes.
     *
     * The image media type is detected from its content.
     *
     * An OriginalStoredEvent is dispatched after successful persistence.
     * No lifecycle event is dispatched if validation or storage fails.
     *
     * Exceptions thrown during event dispatch are propagated without
     * rolling back the stored original.
     *
     * If dispatch fails, the original remains stored even though
     * its generated identifier is not returned to the caller.
     *
     * @param string $bytes The raw image content.
     *
     * @return string The generated identifier assigned to the original.
     *
     * @throws RandomException If a unique identifier cannot be generated.
     * @throws InvalidOriginalImageException If the image header is invalid.
     */
    public function storeOriginal(string $bytes): string
    {
        return $this->core->storeOriginal($bytes);
    }

    /**
     * Read an image from a local file and store it as an original.
     *
     * The media type is checked against the file contents and the image header.
     *
     * This operation follows the same lifecycle event and exception
     * propagation semantics as storeOriginal().
     *
     * An OriginalStoredEvent is dispatched exactly once after successful
     * persistence.
     *
     * @param string $path The path to the source image file.
     *
     * @return string The generated identifier assigned to the original.
     *
     * @throws RuntimeException If the source file cannot be read.
     * @throws RandomException If a unique identifier cannot be generated.
     * @throws InvalidOriginalImageException If the image header is invalid
     *     or disagrees with the detected file type.
     *
     * @see self::storeOriginal()
     */
    public function storeOriginalFromFile(string $path): string
    {
        $bytes = is_file($path) ? @file_get_contents($path) : false;

        if ($bytes === false) {
            throw new RuntimeException("Could not read the image file '$path'.");
        }

        return $this->core->storeOriginal($bytes, $path);
    }

    /**
     * Retrieve an existing variant or generate and store it if absent.
     *
     * A generator must be registered for the requested variant name,
     * even when the variant is already stored.
     *
     * An existing variant is returned without invoking the generator
     * or dispatching a lifecycle event.
     *
     * A missing variant is generated from its associated original image.
     * A VariantGeneratedEvent is dispatched after successful persistence.
     *
     * Concurrent calls may generate the same variant more than once.
     * Exactly-once generation and event publication are not guaranteed.
     *
     * No lifecycle event is dispatched if generation or storage fails.
     *
     * Exceptions thrown during event dispatch are propagated without
     * rolling back the stored variant.
     *
     * @param string $originalId The identifier of the original image.
     * @param string $variantName The name identifying the requested variant.
     *
     * @return StoredImage The existing or newly generated variant.
     *
     * @throws UnconfiguredVariantException If no generator is registered.
     * @throws VariantReadException If an existing variant cannot be read.
     * @throws OriginalNotFoundException If generation is required and
     *     the original image does not exist.
     * @throws OriginalReadException If the original image cannot be read.
     * @throws VariantGenerationException If the variant cannot be generated or encoded.
     * @throws VariantWriteException If the variant cannot be written or published.
     */
    public function getOrGenerateVariant(string $originalId, string $variantName): StoredImage
    {
        return $this->core->getOrGenerateVariant(
            $originalId,
            $variantName,
            $this->generatorFor($variantName),
        );
    }

    /**
     * Generate and store a fresh version of a named variant.
     *
     * The currently stored variant, if any, is replaced by the newly
     * generated image according to the storage implementation's contract.
     *
     * Unlike getOrGenerateVariant(), this operation always invokes
     * the configured generator when the original can be retrieved.
     *
     * A VariantGeneratedEvent is dispatched after successful persistence.
     * No lifecycle event is dispatched if generation or storage fails.
     *
     * Exceptions thrown during event dispatch are propagated without
     * rolling back the stored variant.
     *
     * @param string $originalId The identifier of the original image.
     * @param string $variantName The name identifying the variant.
     *
     * @return StoredImage The newly generated and stored variant.
     *
     * @throws UnconfiguredVariantException If no generator is registered.
     * @throws OriginalNotFoundException If the original image does not exist.
     * @throws OriginalReadException If the original image cannot be read.
     * @throws VariantGenerationException If the variant cannot be generated or encoded.
     * @throws VariantWriteException If the variant cannot be written or published.
     */
    public function regenerateVariant(
        string $originalId,
        string $variantName
    ): StoredImage {
        return $this->core->generateVariant(
            $originalId,
            $variantName,
            $this->generatorFor($variantName),
        );
    }

    /**
     * Delete a named variant associated with an original image.
     *
     * Variant deletion is independent of the configured generators.
     * A variant can be deleted even if its generator is no longer registered.
     *
     * The operation does not perform preliminary reads or modify
     * the application's generator configuration.
     *
     * The original image and all other variants must remain unchanged.
     *
     * A VariantDeletedEvent is dispatched after successful deletion.
     * No lifecycle event is dispatched when deletion returns false.
     *
     * Exceptions thrown during event dispatch are propagated without
     * rolling back the completed deletion.
     *
     * @param string $originalId The identifier of the original image.
     * @param string $variantName The name identifying the variant to delete.
     *
     * @return bool True if deletion was completed, false if the variant
     *     does not exist and no incomplete deletion remains.
     *
     * @throws UnsupportedOperationException If the storage does not support deletion.
     * @throws VariantDeletionException If deletion cannot be completed.
     */
    public function deleteVariant(
        string $originalId,
        string $variantName,
    ): bool {
        return $this->core->deleteVariant(
            $originalId,
            $variantName,
        );
    }

    /**
     * Resolve the generator registered for a variant name.
     *
     * @param string $variantName The name identifying the requested variant.
     *
     * @return VariantGeneratorInterface The registered generator.
     *
     * @throws UnconfiguredVariantException If no generator is registered.
     */
    private function generatorFor(string $variantName): VariantGeneratorInterface
    {
        return $this->variantGenerators[$variantName]
            ?? throw new UnconfiguredVariantException($variantName);
    }

    /**
     * List the built-in engine names recognized by the Core.
     *
     * @return list<string> The built-in engine names in lexical order.
     */
    public static function getBuiltInEngineNames(): array
    {
        $names = array_keys(self::BUILT_IN_ENGINES);
        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * Resolve a built-in image engine by name.
     *
     * @throws UnknownEngineException If the engine name is unknown.
     */
    public static function resolveEngine(string $engineName): ImageEngineInterface
    {
        $engineClass = self::BUILT_IN_ENGINES[$engineName]
            ?? throw new UnknownEngineException($engineName);

        return new $engineClass();
    }

    /**
     * Build generators for variant definitions without explicit generators.
     *
     * Explicitly registered generators take precedence over definitions
     * with the same array key.
     *
     * The image processing engine is instantiated only when at least
     * one definition requires a generator.
     *
     * @param string $engineName The name of the image processing engine.
     * @param array<int|string, VariantGeneratorInterface> $generators
     *     Explicitly registered generators.
     * @param array<int|string, VariantDefinition> $definitions
     *     Variant definitions used to build missing generators.
     *
     * @return array<int|string, VariantGeneratorInterface>
     *     The merged collection of explicit and generated variant generators.
     *
     * @throws UnknownEngineException If a required engine cannot be resolved.
     */
    private static function buildVariantGenerators(
        string $engineName,
        array $generators,
        array $definitions,
    ): array {
        $pendingDefinitions = array_diff_key($definitions, $generators);

        if ($pendingDefinitions === []) {
            return $generators;
        }

        $engine = self::resolveEngine($engineName);

        foreach ($pendingDefinitions as $name => $definition) {
            $generators[$name] = new VariantGenerator($definition, $engine);
        }

        return $generators;
    }
}
