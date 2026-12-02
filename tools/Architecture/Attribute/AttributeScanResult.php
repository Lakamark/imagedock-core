<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Attribute;

/**
 * Represents the named PHP declarations and their resolved attributes
 * discovered during a source file scan.
 */
final readonly class AttributeScanResult
{
    /**
     * @param array<string, list<string>> $declarations
     *     The fully qualified declaration names and their attributes.
     */
    public function __construct(
        private array $declarations,
    ) {
    }

    /**
     * Returns the discovered declarations and their attributes.
     *
     * @return array<string, list<string>>
     */
    public function getDeclarations(): array
    {
        return $this->declarations;
    }
}
