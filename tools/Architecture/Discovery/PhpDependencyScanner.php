<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Discovery;

use ImageDock\Tools\Architecture\Dependency\DependencyCollector;
use ImageDock\Tools\Architecture\Dependency\DependencyScanResult;
use ImageDock\Tools\Architecture\Parser\PhpSourceParser;
use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;

final readonly class PhpDependencyScanner
{
    public function __construct(
        private PhpSourceParser $parser = new PhpSourceParser(),
    ) {
    }

    /**
     * Scans a PHP source file for import declarations and class references.
     *
     * Returns unique imports and references separately, preserving their
     * original spelling and discovery order within each collection.
     *
     * @param string $path The path to the PHP source file.
     *
     * @return DependencyScanResult The discovered imports and class references.
     *
     * @throws SourceFileReadException If the source file cannot be read.
     * @throws SourceFileParseException If the source file cannot be parsed.
     */
    public function scan(string $path): DependencyScanResult
    {
        $collector = new DependencyCollector();

        $this->parser->parse($path, $collector);

        return new DependencyScanResult(
            imports: $this->deduplicateDependencies($collector->getImports()),
            references: $this->deduplicateDependencies($collector->getReferences()),
        );
    }

    /**
     * Removes duplicate class dependencies using case-insensitive comparison.
     *
     * Preserves the original spelling and discovery order of each dependency.
     *
     * @param list<string> $dependencies The discovered class dependencies.
     *
     * @return list<string> The unique class dependencies.
     */
    private function deduplicateDependencies(array $dependencies): array
    {
        $unique = [];

        foreach ($dependencies as $dependency) {
            $key = strtolower($dependency);

            $unique[$key] ??= $dependency;
        }

        return array_values($unique);
    }
}
