<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation;

use ImageDock\Tools\Architecture\Dependency\DependencyScanResult;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;

/**
 * Defines a rule for validating external dependencies against
 * the architecture of ImageDock Core.
 */
interface ExternalDependencyRuleInterface
{
    /**
     * Validates the dependencies of an external PHP source file.
     *
     * @param PhpSymbolIndex $index The Core symbol index.
     * @param DependencyScanResult $dependencies The external dependencies.
     * @param string $path The external source file path.
     *
     * @return list<ArchitectureViolation>
     */
    public function validate(
        PhpSymbolIndex $index,
        DependencyScanResult $dependencies,
        string $path,
    ): array;
}
