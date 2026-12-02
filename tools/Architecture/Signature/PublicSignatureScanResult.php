<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Signature;

/**
 * Contains the public signature references collected from a PHP source file.
 */
final readonly class PublicSignatureScanResult
{
    /**
     * @param array<string, list<string>> $references References indexed
     *     by fully qualified symbol name.
     */
    public function __construct(
        private array $references,
    ) {
    }

    /**
     * Returns the public signature references for each declared symbol.
     *
     * @return array<string, list<string>>
     */
    public function getReferences(): array
    {
        return $this->references;
    }
}
