<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation\Rules;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Tools\Architecture\Dependency\DependencyScanResult;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;
use ImageDock\Tools\Architecture\Validation\ExternalDependencyRuleInterface;

/**
 * Prevents external consumers from depending on internal Core symbols.
 */
final class ExternalDependencyBoundaryRule implements ExternalDependencyRuleInterface
{
    /**
     * Validates imported and referenced symbols against the Core architecture.
     *
     * Each internal dependency produces at most one violation per source file.
     *
     * @return list<ArchitectureViolation>
     */
    public function validate(
        PhpSymbolIndex $index,
        DependencyScanResult $dependencies,
        string $path,
    ): array {
        $violations = [];
        $reportedSymbols = [];

        $references = [
            ...$dependencies->getImports(),
            ...$dependencies->getReferences(),
        ];

        foreach ($references as $reference) {
            $target = $index->get($reference);

            if ($target === null || !$target->hasAttribute(Internal::class)) {
                continue;
            }

            $name = $target->getName();
            $key = strtolower($name);

            if (isset($reportedSymbols[$key])) {
                continue;
            }

            $reportedSymbols[$key] = true;

            $violations[] = new ArchitectureViolation(
                rule: 'boundary.external_dependency',
                symbol: $name,
                path: $path,
                message: sprintf(
                    'External consumers must not depend on the internal symbol "%s".',
                    $name,
                ),
            );
        }

        return $violations;
    }
}
