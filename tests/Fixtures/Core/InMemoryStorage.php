<?php

namespace ImageDock\Tests\Fixtures\Core;

use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use RuntimeException;

final class InMemoryStorage implements StorageInterface
{
    /** @var array<string, StoredImage> */
    private array $originals = [];

    /** @var array<string, array<string, StoredImage>> */
    private array $variants = [];

    public function supportsMediaType(string $mediaType): bool
    {
        return true;
    }

    public function storeOriginal(string $id, StoredImage $image): void
    {
        if (isset($this->originals[$id])) {
            throw new RuntimeException("An original with ID '$id' already exists.");
        }

        $this->originals[$id] = $image;
    }

    public function findOriginal(string $id): ?StoredImage
    {
        return $this->originals[$id] ?? null;
    }

    public function storeVariant(
        string $originalId,
        string $variantName,
        StoredImage $image,
    ): void {
        $this->variants[$originalId][$variantName] = $image;
    }

    public function findVariant(string $originalId, string $variantName): ?StoredImage
    {
        return $this->variants[$originalId][$variantName] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function deleteVariant(
        string $originalId,
        string $variantName,
    ): bool {
        if (!isset($this->variants[$originalId][$variantName])) {
            return false;
        }

        unset($this->variants[$originalId][$variantName]);

        if ($this->variants[$originalId] === []) {
            unset($this->variants[$originalId]);
        }

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function deleteOriginal(string $id): bool
    {
        if (!isset($this->originals[$id])) {
            return false;
        }

        unset($this->originals[$id], $this->variants[$id]);

        return true;
    }
}
