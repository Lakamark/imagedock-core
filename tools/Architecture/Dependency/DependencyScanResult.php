<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Dependency;

/**
 * Represents the imports and class references discovered
 * during PHP source analysis.
 */
final readonly class DependencyScanResult
{
    /**
     * Creates an immutable dependency scan result.
     *
     * @param list<string> $imports The discovered import declarations.
     * @param list<string> $references The discovered class references.
     */
    public function __construct(
        private array $imports,
        private array $references,
    ) {
    }

    /**
     * Returns the discovered import declarations.
     *
     * @return list<string> The discovered imports.
     */
    public function getImports(): array
    {
        return $this->imports;
    }

    /**
     * Returns the discovered class references.
     *
     * @return list<string> The discovered class references.
     */
    public function getReferences(): array
    {
        return $this->references;
    }
}
