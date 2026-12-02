<?php

declare(strict_types=1);

namespace ImageDock\Core\Operations;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Storage\StorageListingInterface;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Event\EventPublisher;
use ImageDock\Core\Event\Variant\VariantDeletedEvent;
use ImageDock\Core\Event\Variant\VariantGeneratedEvent;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\OriginalNotFoundException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantGenerationException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use InvalidArgumentException;

/**
 * Coordinates lifecycle operations related to image variants.
 *
 * This component manages variant retrieval, listing, generation,
 * persistence, and deletion without depending on a specific image
 * engine or storage implementation.
 *
 * Original image retrieval is delegated to OriginalOperations.
 * Image transformation is delegated to the provided variant generator.
 * Variant persistence and deletion are delegated to the storage adapter.
 *
 * Lifecycle events are published through the shared event publisher
 * after successful generation and deletion operations.
 *
 * Exceptions thrown during event publication are propagated
 * without rolling back completed storage operations.
 *
 * This component does not depend on a specific event dispatcher.
 *
 * @internal
 */
#[Internal]
final readonly class VariantOperations
{
    /**
     * Initialize image variant operations.
     *
     * The storage adapter handles variant retrieval, listing,
     * persistence, and deletion.
     *
     * Original image retrieval is delegated to the shared
     * original operation component.
     *
     * The event publisher is shared with other operation components.
     *
     * @param StorageInterface $storage The storage adapter responsible
     *     for variant storage operations.
     * @param OriginalOperations $originals The component responsible
     *     for original image retrieval.
     * @param EventPublisher $eventPublisher The shared publisher
     *     responsible for publishing lifecycle events.
     */
    public function __construct(
        private StorageInterface $storage,
        private OriginalOperations $originals,
        private EventPublisher $eventPublisher,
    ) {
    }

    /**
     * List the names of published variants associated with an original.
     *
     * Listing requires a storage adapter implementing
     * StorageListingInterface.
     *
     * No lifecycle event is published.
     *
     * @param string $originalId The associated original image ID.
     *
     * @return list<string> The variant names in lexical order,
     *     or an empty list if no variants are published.
     *
     * @throws UnsupportedOperationException If the adapter does not support listing.
     * @throws VariantReadException If the variants cannot be listed.
     * @throws InvalidArgumentException If the original ID is invalid for the storage adapter.
     */
    public function listNames(string $originalId): array
    {
        if (!$this->storage instanceof StorageListingInterface) {
            throw new UnsupportedOperationException(
                'Listing variants is not supported by the storage adapter.',
            );
        }

        return $this->storage->listVariants($originalId);
    }

    /**
     * Retrieve a named variant associated with an original image.
     *
     * This operation only retrieves an existing stored variant.
     * It does not invoke a generator or perform a separate check
     * for the existence of the associated original.
     *
     * Storage read failures are propagated to the caller.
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
    public function get(
        string $originalId,
        string $variantName,
    ): ?StoredImage {
        return $this->storage->findVariant($originalId, $variantName);
    }

    /**
     * Generate and store a named variant of an existing original.
     *
     * The original is retrieved before invoking the generator.
     * If the original is missing or cannot be read, generation
     * is not attempted.
     *
     * Generation is performed regardless of whether a variant
     * with the same name already exists.
     *
     * The generated image is persisted only after successful generation.
     * Replacement behavior is governed by the storage adapter contract.
     *
     * A VariantGeneratedEvent is published after successful persistence,
     * whether the variant is newly generated or regenerated.
     *
     * The event contains the original identifier, the variant name,
     * and the StoredImage instance passed to the storage adapter.
     *
     * No lifecycle event is published if original retrieval,
     * variant generation, or persistence fails.
     *
     * Exceptions thrown during event publication are propagated
     * without rolling back the stored variant.
     *
     * @param string $originalId The original image ID.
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
    public function generate(
        string $originalId,
        string $variantName,
        VariantGeneratorInterface $generator,
    ): StoredImage {
        $original = $this->originals->get($originalId);

        if ($original === null) {
            throw new OriginalNotFoundException($originalId);
        }

        $variant = $generator->generate($original);

        $this->storage->storeVariant($originalId, $variantName, $variant);

        $this->eventPublisher->publish(
            new VariantGeneratedEvent(
                originalId: $originalId,
                variantName: $variantName,
                image: $variant,
            ),
        );

        return $variant;
    }

    /**
     * Retrieve an existing variant or generate it if absent.
     *
     * Storage is queried before invoking the generator.
     * An existing variant is returned without regeneration
     * or lifecycle event publication.
     *
     * Generation is attempted only when storage returns null.
     * A storage read failure does not trigger regeneration.
     *
     * When generation is required, this operation follows the
     * lifecycle event semantics of generate().
     *
     * A VariantGeneratedEvent is published after successful persistence.
     *
     * Exceptions thrown during event publication are propagated
     * without rolling back the stored variant.
     *
     * This operation does not guarantee that concurrent calls
     * generate the variant only once.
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
     *
     * @see self::generate()
     */
    public function getOrGenerate(
        string $id,
        string $variantName,
        VariantGeneratorInterface $generator,
    ): StoredImage {
        return $this->get($id, $variantName)
            ?? $this->generate($id, $variantName, $generator);
    }

    /**
     * Delete a named variant through the configured storage.
     *
     * The deletion is delegated directly to the storage without
     * performing preliminary existence checks.
     *
     * The storage is responsible for completing any pending deletion
     * and preserving the original image and all other variants.
     *
     * A VariantDeletedEvent is published after successful deletion.
     *
     * The event contains the original identifier and the name
     * of the deleted variant.
     *
     * No lifecycle event is published when the storage adapter
     * returns false or throws an exception.
     *
     * Exceptions thrown during event publication are propagated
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
    public function delete(
        string $originalId,
        string $variantName,
    ): bool {

        $deleted = $this->storage->deleteVariant(
            $originalId,
            $variantName,
        );

        if ($deleted) {
            $this->eventPublisher->publish(
                new VariantDeletedEvent(
                    originalId: $originalId,
                    variantName: $variantName,
                ),
            );
        }

        return $deleted;
    }
}
