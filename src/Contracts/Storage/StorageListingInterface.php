<?php

declare(strict_types=1);

namespace ImageDock\Core\Contracts\Storage;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Exception\Operation\UnsupportedOperationException;
use ImageDock\Core\Exception\Original\OriginalReadException;
use ImageDock\Core\Exception\Variant\VariantReadException;
use InvalidArgumentException;

/**
 * Exposes stored image discovery for adapters that support listing.
 *
 * This optional storage capability provides access to published
 * original identifiers and variant names without retrieving
 * their image contents.
 *
 * Implementations must return unique results in case-sensitive
 * lexical order, independently of the current locale.
 *
 * Listing failures must not be reported as empty results.
 *
 * Implementations must report storage failures using the
 * operation-specific exceptions defined by this contract.
 *
 * Persistence-specific exceptions must not be exposed directly
 * to consumers. When wrapping an underlying exception,
 * its original cause must be preserved.
 *
 * Listing operations must not generate, replace, or delete images.
 *
 * ImageDock does not publish lifecycle events for listing operations.
 */
#[PublicApi]
#[ExtensionPoint]
interface StorageListingInterface
{
    /**
     * List published original IDs in lexical order.
     *
     * Only published originals are included in the result.
     * Originals pending deletion are excluded.
     *
     * An empty result indicates that no published originals exist,
     * not that the listing operation has failed.
     *
     * @return list<string> The original IDs, or an empty list
     *     when none are published.
     *
     * @throws UnsupportedOperationException If the storage configuration
     *     prevents listing.
     * @throws OriginalReadException If the originals cannot be listed.
     */
    public function listOriginals(): array;

    /**
     * List published variant names for an original in lexical order.
     *
     * Listing is independent of the configured variant generators.
     * Stored variants whose generators are no longer configured
     * must remain discoverable.
     *
     * An empty result must not be used to conceal a listing failure.
     *
     * @param string $originalId The associated original image ID.
     *
     * @return list<string> The variant names, or an empty list if none are
     *     published or the original is absent or pending deletion.
     *
     * @throws InvalidArgumentException If the original ID is invalid
     *     for the storage adapter.
     * @throws UnsupportedOperationException If the storage configuration
     *     prevents listing.
     * @throws VariantReadException If the variants cannot be listed.
     */
    public function listVariants(string $originalId): array;
}
