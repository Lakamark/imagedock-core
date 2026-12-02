<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Symbol;

/**
 * Represents a named PHP declaration and its associated metadata.
 *
 * Preserves the original declaration name, source file path,
 * and resolved attribute names.
 */
final readonly class PhpSymbol
{
    /**
     * @param string $name The fully qualified symbol name.
     * @param string $path The source file path.
     * @param list<string> $attributes The declared attribute names.
     * @param list<string> $publicSignatureReferences The type references
     *     exposed through public and protected signatures.
     */
    public function __construct(
        private string $name,
        private string $path,
        private array $attributes,
        private array $publicSignatureReferences = [],
    ) {
    }

    /**
     * Returns the fully qualified declaration name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the source file path.
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Returns the resolved attribute names in discovery order.
     *
     * @return list<string>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Determines whether the symbol declares the specified attribute.
     *
     * Attribute names are compared case-insensitively, consistently
     * with PHP class name resolution.
     *
     * @param string $attribute The fully qualified attribute name.
     */
    public function hasAttribute(string $attribute): bool
    {
        foreach ($this->attributes as $declaredAttribute) {
            if (strcasecmp($declaredAttribute, $attribute) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the type references exposed through public and protected signatures.
     *
     * @return list<string>
     */
    public function getPublicSignatureReferences(): array
    {
        return $this->publicSignatureReferences;
    }
}
