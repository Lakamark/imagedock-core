<?php

declare(strict_types=1);

namespace ImageDock\Core\Contracts\Storage;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Core\Exception\Original\OriginalAlreadyExistsException;
use ImageDock\Core\Exception\Original\OriginalDeletionException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Original\OriginalWriteException;
use ImageDock\Core\Exception\Storage\UnsupportedMediaTypeException;
use ImageDock\Core\Exception\Variant\VariantDeletionException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use ImageDock\Core\Exception\Variant\VariantWriteException;
use InvalidArgumentException;

/**
 * Defines the storage contract for original images and their named variants.
 *
 * An original image is uniquely identified by its ID within the storage.
 * A variant is uniquely identified by the combination of its original
 * image ID and its variant name.
 *
 * Implementations are responsible for persisting, retrieving, replacing,
 * and deleting images according to the guarantees defined by this contract.
 *
 * Storage implementations may use different persistence mechanisms,
 * including local filesystems, databases, and remote storage services.
 *
 * The physical storage layout, file naming strategy, synchronization
 * mechanisms, and recovery procedures are implementation details.
 *
 * Missing images must be distinguished from storage failures.
 * Implementations must not report a failed operation as a missing image.
 *
 * Storage failures must be reported using the operation-specific
 * exceptions defined by this contract.
 *
 * Implementations must not expose persistence-specific exceptions
 * directly to consumers. When wrapping an underlying exception,
 * its original cause must be preserved.
 *
 * Implementations may impose additional constraints on identifiers
 * and variant names. Invalid values must be rejected explicitly.
 */
#[PublicApi]
#[ExtensionPoint]
interface StorageInterface
{
    /**
     * Determine whether the storage accepts the given media type for writes.
     *
     * Media type support applies to both original images and variants.
     * A supported media type does not guarantee that the supplied image
     * content is valid or that a subsequent write will succeed.
     *
     * @param string $mediaType The media type to evaluate.
     *
     * @return bool True if the media type is supported, false otherwise.
     */
    public function supportsMediaType(string $mediaType): bool;

    /**
     * Store an original image under a new identifier.
     *
     * The supplied identifier must not already identify a stored original,
     * regardless of the media type of the existing image.
     *
     * Implementations must not replace an existing original.
     *
     * A failed write must preserve any existing original and must not
     * expose a partially written image through the storage contract.
     *
     * @param string $id The unique identifier of the original image.
     * @param StoredImage $image The image content and its media type.
     *
     * @throws InvalidArgumentException If the original ID is invalid.
     * @throws InvalidOriginalImageException If the image header is invalid.
     * @throws UnsupportedMediaTypeException If the media type is unsupported.
     * @throws OriginalAlreadyExistsException If the original ID is already
     *     in use or reserved by a pending deletion.
     * @throws OriginalWriteException If the original cannot be stored.
     */
    public function storeOriginal(string $id, StoredImage $image): void;

    /**
     * Retrieve an original image by its identifier.
     *
     * Implementations must distinguish an unknown identifier from an
     * existing original that cannot be read.
     *
     * A read operation must not create, replace, or delete an image.
     *
     * @param string $id The identifier of the original image.
     *
     * @return StoredImage|null The stored original, or null if it does not exist.
     *
     * @throws InvalidArgumentException If the original ID is invalid.
     * @throws OriginalReadException If the original cannot be read
     *     or its existence cannot be determined.
     */
    public function findOriginal(string $id): ?StoredImage;

    /**
     * Delete an original image and all its stored variants.
     *
     * The operation includes variants that have no configured generator.
     * If a previous deletion is incomplete, complete it or report the failure.
     *
     * @param string $id The original image identifier.
     *
     * @return bool True if deletion was completed, including after resuming it.
     *              False if the original is absent and no deletion is pending.
     *
     * @throws InvalidArgumentException If the original ID is invalid.
     * @throws UnsupportedOperationException If original deletion is not supported.
     * @throws OriginalDeletionException If deletion cannot be completed.
     */
    public function deleteOriginal(string $id): bool;

    /**
     * Store or replace a named variant associated with an original image.
     *
     * The associated original must exist and must not be pending deletion.
     * Implementations must prevent the publication of variants associated
     * with unavailable originals.
     *
     * The combination of the original image ID and the variant name
     * identifies the logical variant independently of its media type.
     *
     * If the variant already exists, a successful write must replace
     * the previously published version.
     *
     * A failed write must preserve any existing published variant and
     * must not expose a partially written replacement.
     *
     * The original image and all other variants must remain unchanged.
     *
     * @param string $originalId The identifier of the associated original image.
     * @param string $variantName The name identifying the variant.
     * @param StoredImage $image The variant content and its media type.
     *
     * @throws InvalidArgumentException If the original ID or variant name is invalid.
     * @throws UnsupportedMediaTypeException If the media type is unsupported.
     * @throws VariantWriteException If the associated original is unavailable
     *     or the variant cannot be written or published.
     */
    public function storeVariant(
        string $originalId,
        string $variantName,
        StoredImage $image,
    ): void;

    /**
     * Retrieve a named variant associated with an original image.
     *
     * Implementations must return the currently published version
     * of the requested variant.
     *
     * An unavailable or unreadable published variant must not be
     * reported as a missing variant.
     *
     * This operation must not generate, replace, or delete a variant.
     *
     * @param string $originalId The identifier of the associated original image.
     * @param string $variantName The name identifying the variant.
     *
     * @return StoredImage|null The stored variant, or null if no published
     *                          variant exists.
     *
     * @throws InvalidArgumentException If the original ID or variant name is invalid.
     * @throws VariantReadException If the variant cannot be read
     *     or its existence cannot be determined.
     */
    public function findVariant(
        string $originalId,
        string $variantName,
    ): ?StoredImage;

    /**
     * Delete a named variant associated with an original image.
     *
     * The variant is identified by its original image ID and variant name,
     * independently of its media type or generation configuration.
     *
     * The variant does not need to be currently configured to be deleted.
     *
     * The original image and all other variants must remain unchanged.
     *
     * Implementations must report successful deletion only when the
     * deletion has been completed according to their persistence mechanism.
     *
     * If a previous deletion remains incomplete, the implementation must
     * complete the deletion or report a failure.
     *
     * An incomplete or failed deletion must not be reported as a missing
     * variant.
     *
     * Implementations that do not support variant deletion must explicitly
     * report that the operation is unsupported.
     *
     * @param string $originalId The identifier of the associated original image.
     * @param string $variantName The name identifying the variant.
     *
     * @return bool True if deletion was completed, false if the variant
     *              does not exist and no incomplete deletion remains.
     *
     * @throws InvalidArgumentException If the original ID or variant name is invalid.
     * @throws UnsupportedOperationException If variant deletion is not supported.
     * @throws VariantDeletionException If deletion cannot be completed.
     */
    public function deleteVariant(
        string $originalId,
        string $variantName,
    ): bool;
}
