<?php

declare(strict_types=1);

namespace ImageDock\Core;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\EventPublisher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalNotFoundException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantGenerationException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use ImageDock\Core\Operations\OriginalOperations;
use ImageDock\Core\Operations\VariantOperations;
use InvalidArgumentException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Random\RandomException;

/**
 * Coordinates internal ImageDock original and variant operations.
 *
 * The Core acts as an internal facade over the operation components,
 * providing a unified entry point for image lifecycle operations.
 *
 * Image persistence is delegated to the configured storage adapter,
 * while variant generation is delegated to the provided generator.
 *
 * Original and variant operations share the same storage adapter
 * and event publisher.
 *
 * Lifecycle events are published by the operation components after
 * successful state-changing operations.
 *
 * The Core does not depend on a specific storage implementation
 * or image processing engine.
 *
 * This class is an internal implementation detail.
 * External consumers must use ImageDockApplication.
 */
#[Internal]
final readonly class ImageDockCore
{
    private OriginalOperations $originalOperations;
    private VariantOperations $variantOperations;

    /**
     * Initialize the Core with shared operation dependencies.
     *
     * The same storage adapter and event publisher are shared by
     * original and variant operations.
     *
     * When no dispatcher is provided, the Core creates a default
     * dispatcher backed by an empty listener provider.
     *
     * The event publisher isolates operation components from the
     * underlying PSR-14 dispatching contract.
     *
     * @param StorageInterface $originals The storage adapter used
     *     for originals and variants.
     * @param EventDispatcherInterface|null $eventDispatcher
     *     The optional PSR-14 dispatcher used to publish lifecycle events.
     */
    public function __construct(
        StorageInterface $originals,
        ?EventDispatcherInterface $eventDispatcher = null,
    ) {
        $eventDispatcher ??= new EventDispatcher(
            new ListenerProvider(),
        );

        $eventPublisher = new EventPublisher($eventDispatcher);

        $this->originalOperations = new OriginalOperations(
            $originals,
            $eventPublisher,
        );

        $this->variantOperations = new VariantOperations(
            $originals,
            $this->originalOperations,
            $eventPublisher,
        );
    }

    /**
     * List published original IDs in lexical order.
     *
     * No lifecycle event is published.
     *
     * @return list<string>
     * @throws UnsupportedOperationException If the storage does not support listing.
     * @throws OriginalReadException If the originals cannot be listed.
     */
    public function listOriginals(): array
    {
        return $this->originalOperations->listIds();
    }

    /**
     * List published variant names for an original in lexical order.
     *
     * No lifecycle event is published.
     *
     * @return list<string>
     * @throws UnsupportedOperationException If the storage does not support listing.
     * @throws VariantReadException If the variants cannot be listed.
     * @throws InvalidArgumentException If the original ID is invalid for the storage adapter.
     */
    public function listVariants(string $originalId): array
    {
        return $this->variantOperations->listNames($originalId);
    }

    /**
     * Validate and store an original image.
     *
     * The image media type is detected from its content.
     * A randomly generated identifier is assigned to the original
     * before it is passed to the storage adapter.
     *
     * The original operation publishes an OriginalStoredEvent
     * after successful persistence.
     *
     * Exceptions thrown during event dispatch are propagated
     * without rolling back the stored original.
     *
     * @param string $bytes The raw image content.
     *
     * @param string|null $sourcePath The source file path, when available.
     * @return string The generated original image ID.
     *
     * @throws RandomException If an ID cannot be generated.
     * @throws InvalidOriginalImageException If the image header is invalid
     *     or disagrees with the detected file type.
     */
    public function storeOriginal(
        string $bytes,
        ?string $sourcePath = null,
    ): string {
        return $this->originalOperations->store($bytes, $sourcePath);
    }

    /**
     * Retrieve a stored original image by its identifier.
     *
     * This operation does not transform or modify the stored image.
     *
     * No lifecycle event is published.
     *
     * @param string $id The original image ID.
     *
     * @return StoredImage|null The stored original, or null if absent.
     *
     * @throws OriginalReadException If the original cannot be read.
     */
    public function getOriginal(string $id): ?StoredImage
    {
        return $this->originalOperations->get($id);
    }

    /**
     * Delete an original and all its stored variants.
     *
     * The original operation publishes an OriginalDeletedEvent
     * after successful cascade deletion.
     *
     * Individual VariantDeletedEvent instances are not published
     * for variants removed during cascade deletion.
     *
     * No lifecycle event is published when deletion returns false.
     *
     * Exceptions thrown during event dispatch are propagated
     * without rolling back the completed deletion.
     *
     * @param string $id The original image ID.
     *
     * @return bool True if deletion was completed, false if the original
     *     is absent and no deletion is pending.
     *
     * @throws UnsupportedOperationException If original deletion is not supported.
     * @throws OriginalDeletionException If deletion cannot be completed.
     */
    public function deleteOriginal(string $id): bool
    {
        return $this->originalOperations->delete($id);
    }

    /**
     * Retrieve a named variant associated with an original image.
     *
     * Only an existing stored variant is returned. This operation
     * does not generate a variant when it is absent.
     *
     * No lifecycle event is published.
     *
     * @param string $originalId The original image ID.
     * @param string $variantName The name of the variant to retrieve.
     *
     * @return StoredImage|null The stored variant, or null if absent.
     *
     * @throws VariantReadException If the stored variant cannot be read.
     */
    public function getVariant(
        string $originalId,
        string $variantName,
    ): ?StoredImage {
        return $this->variantOperations->get(
            $originalId,
            $variantName,
        );
    }

    /**
     * Generate and store a named variant of an existing original.
     *
     * The original image is retrieved from storage and passed to
     * the provided generator. The generated image is then persisted
     * under the specified variant name.
     *
     * Generation is performed even when a stored variant already exists.
     * The existing variant is replaced according to the storage contract.
     *
     * The variant operation publishes a VariantGeneratedEvent
     * after successful persistence.
     *
     * Exceptions thrown during event dispatch are propagated
     * without rolling back the stored variant.
     *
     * @param string $id The original image ID.
     * @param string $variantName The name assigned to the variant.
     * @param VariantGeneratorInterface $generator The variant generator.
     *
     * @return StoredImage The generated and stored variant.
     *
     * @throws OriginalNotFoundException If the original does not exist.
     * @throws OriginalReadException If the original cannot be read.
     * @throws VariantGenerationException If variant generation fails.
     * @throws VariantWriteException If the variant cannot be stored.
     */
    public function generateVariant(
        string $id,
        string $variantName,
        VariantGeneratorInterface $generator,
    ): StoredImage {
        return $this->variantOperations->generate(
            $id,
            $variantName,
            $generator,
        );
    }

    /**
     * Retrieve an existing variant or generate and store it if absent.
     *
     * Storage is queried before invoking the generator. If the named
     * variant already exists, it is returned without regeneration
     * or lifecycle event publication.
     *
     * A storage read failure is propagated rather than treated as
     * a missing variant.
     *
     * When generation is required, the variant operation publishes
     * a VariantGeneratedEvent after successful persistence.
     *
     * Exceptions thrown during event dispatch are propagated
     * without rolling back the stored variant.
     *
     * @param string $id The original image ID.
     * @param string $variantName The name of the requested variant.
     * @param VariantGeneratorInterface $generator The generator used
     *     when the variant is absent.
     *
     * @return StoredImage The existing or newly generated variant.
     *
     * @throws VariantReadException If the stored variant cannot be read.
     * @throws OriginalNotFoundException If generation is required
     *     and the original does not exist.
     * @throws OriginalReadException If the original cannot be read.
     * @throws VariantGenerationException If variant generation fails.
     * @throws VariantWriteException If the variant cannot be stored.
     */
    public function getOrGenerateVariant(
        string $id,
        string $variantName,
        VariantGeneratorInterface $generator,
    ): StoredImage {
        return $this->variantOperations->getOrGenerate(
            $id,
            $variantName,
            $generator,
        );
    }

    /**
     * Delete a named variant through the configured storage.
     *
     * The deletion is delegated directly to the storage without
     * checking the existence of the original or the variant.
     *
     * The storage is responsible for completing any pending deletion
     * and preserving the original image and all other variants.
     *
     * The variant operation publishes a VariantDeletedEvent
     * after successful deletion.
     *
     * No lifecycle event is published when deletion returns false.
     *
     * Exceptions thrown during event dispatch are propagated
     * without rolling back the completed deletion.
     *
     * @param string $originalId The identifier of the associated original image.
     * @param string $variantName The name identifying the variant.
     *
     * @return bool True if deletion was completed, false if the variant
     *     does not exist and no incomplete deletion remains.
     *
     * @throws UnsupportedOperationException If variant deletion is not supported.
     * @throws VariantDeletionException If deletion cannot be completed.
     */
    public function deleteVariant(
        string $originalId,
        string $variantName,
    ): bool {
        return $this->variantOperations->delete(
            $originalId,
            $variantName,
        );
    }
}
