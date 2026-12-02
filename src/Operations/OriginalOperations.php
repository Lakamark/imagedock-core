<?php

declare(strict_types=1);

namespace ImageDock\Core\Operations;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Storage\StorageListingInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Event\EventPublisher;
use ImageDock\Core\Event\Original\OriginalDeletedEvent;
use ImageDock\Core\Event\Original\OriginalStoredEvent;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use Random\RandomException;
use Symfony\Component\Mime\Exception\InvalidArgumentException as MimeInvalidArgumentException;
use Symfony\Component\Mime\MimeTypes;

/**
 * Coordinates lifecycle operations related to original images.
 *
 * This component is responsible for image header validation,
 * identifier generation, and access to stored originals.
 *
 * Persistence, retrieval, listing, and deletion are delegated
 * to the provided storage adapter.
 *
 * Lifecycle events are published through the shared event publisher
 * after successful storage and deletion operations.
 *
 * Exceptions thrown during event publication are propagated
 * without rolling back completed storage operations.
 *
 * This component does not depend on a specific storage implementation
 * or event dispatcher and does not perform image transformations.
 *
 * @internal
 */
#[Internal]
final readonly class OriginalOperations
{
    /**
     * Initialize original image operations.
     *
     * The storage adapter handles original image persistence and
     * cascade deletion of associated variants.
     *
     * The event publisher is shared with other operation components.
     *
     * @param StorageInterface $storage The storage adapter responsible
     *     for original image persistence and deletion.
     * @param EventPublisher $eventPublisher The shared publisher
     *     responsible for publishing lifecycle events.
     */
    public function __construct(
        private StorageInterface $storage,
        private EventPublisher $eventPublisher,
    ) {
    }

    /**
     * List the IDs of published original images.
     *
     * Listing requires a storage adapter implementing
     * StorageListingInterface.
     *
     * No lifecycle event is published.
     *
     * @return list<string> The original IDs in lexical order,
     *     or an empty list if no originals are published.
     *
     * @throws UnsupportedOperationException If the adapter does not support listing.
     * @throws OriginalReadException If the originals cannot be listed.
     */
    public function listIds(): array
    {
        if (!$this->storage instanceof StorageListingInterface) {
            throw new UnsupportedOperationException(
                'Listing originals is not supported by the storage adapter.',
            );
        }

        return $this->storage->listOriginals();
    }

    /**
     * Retrieve a stored original image by its identifier.
     *
     * The image is returned without transformation or modification.
     * Storage read failures are propagated to the caller.
     *
     * No lifecycle event is published.
     *
     * @param string $id The original image ID.
     *
     * @return StoredImage|null The stored original, or null if absent.
     *
     * @throws OriginalReadException If the original cannot be read.
     */
    public function get(string $id): ?StoredImage
    {
        return $this->storage->findOriginal($id);
    }

    /**
     * Delete an original and its stored variants through the storage adapter.
     *
     * The storage adapter is responsible for completing cascade deletion
     * and resolving any pending deletion.
     *
     * An OriginalDeletedEvent is published after successful deletion.
     *
     * Individual VariantDeletedEvent instances are not published
     * for variants removed during cascade deletion.
     *
     * No lifecycle event is published when the storage adapter returns false
     * or throws an exception.
     *
     * Exceptions thrown during event publication are propagated
     * without rolling back the completed deletion.
     *
     * @param string $originalId The original image ID.
     *
     * @return bool True if deletion was completed, false if the original
     *     is absent and no deletion is pending.
     *
     * @throws UnsupportedOperationException If original deletion is not supported.
     * @throws OriginalDeletionException If deletion cannot be completed.
     */
    public function delete(string $originalId): bool
    {
        $deleted = $this->storage->deleteOriginal($originalId);

        if ($deleted) {
            $this->eventPublisher->publish(
                new OriginalDeletedEvent($originalId),
            );
        }

        return $deleted;
    }

    /**
     * Validate and store an original image under a generated ID.
     *
     * File imports cross-check the image header with Symfony Mime.
     * The image header provides the canonical type stored for both imports.
     *
     * A randomly generated 32-character hexadecimal identifier
     * is assigned to the image before persistence.
     *
     * Header validation does not guarantee that the entire image
     * can be decoded successfully.
     *
     * An OriginalStoredEvent is published after the storage adapter
     * successfully persists the original image.
     *
     * The event contains the generated identifier and the StoredImage
     * instance passed to the storage adapter.
     *
     * No lifecycle event is published if validation, identifier generation,
     * or persistence fails.
     *
     * Exceptions thrown during event publication are propagated
     * without rolling back the stored original.
     *
     * If event publication fails, the generated identifier is not
     * returned to the caller.
     *
     * @param string $bytes The raw image content.
     * @param string|null $sourcePath The source file path, when available.
     *
     * @return string The generated original image ID.
     *
     * @throws RandomException If an ID cannot be generated.
     * @throws InvalidOriginalImageException If the image header is invalid
     *     or disagrees with the detected file type.
     */
    public function store(
        string $bytes,
        ?string $sourcePath = null,
    ): string {
        $imageInfo = @getimagesizefromstring($bytes);

        if ($imageInfo === false || !str_starts_with($imageInfo['mime'], 'image/')) {
            throw new InvalidOriginalImageException(
                'The content must have a recognized image header.'
            );
        }

        if ($sourcePath !== null) {
            $this->validateFileMediaType($sourcePath, $imageInfo['mime']);
        }

        $id = bin2hex(random_bytes(16));

        $image = new StoredImage($bytes, $imageInfo['mime']);

        $this->storage->storeOriginal($id, $image);

        $this->eventPublisher->publish(
            new OriginalStoredEvent($id, $image),
        );

        return $id;
    }

    private function validateFileMediaType(string $path, string $headerMediaType): void
    {
        $mimeTypes = new MimeTypes();

        if (!$mimeTypes->isGuesserSupported()) {
            return;
        }

        try {
            $fileMediaType = $mimeTypes->guessMimeType($path);
        } catch (MimeInvalidArgumentException) {
            // Keep the validated header when the detector cannot read the source.
            return;
        }

        if (
            $fileMediaType === null
            || $fileMediaType === 'application/octet-stream'
            || $fileMediaType === $headerMediaType
        ) {
            return;
        }

        // Different detectors can return aliases for the same image format.
        $sharedExtensions = array_intersect(
            $mimeTypes->getExtensions($fileMediaType),
            $mimeTypes->getExtensions($headerMediaType),
        );

        if ($sharedExtensions === []) {
            throw new InvalidOriginalImageException(
                'The detected file type does not match the image header.',
            );
        }
    }
}
