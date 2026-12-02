<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation\Rules;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureRuleInterface;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;

/**
 * Requires extension points to belong to the public API.
 */
final class ExtensionPointVisibilityRule implements ArchitectureRuleInterface
{
    /**
     * Reports extension points without a public API classification.
     *
     * @return list<ArchitectureViolation>
     */
    public function validate(PhpSymbolIndex $index): array
    {
        $violations = [];

        foreach ($index->all() as $symbol) {
            if (
                !$symbol->hasAttribute(ExtensionPoint::class)
                || $symbol->hasAttribute(PublicApi::class)
            ) {
                continue;
            }

            $violations[] = new ArchitectureViolation(
                rule: 'classification.extension_visibility',
                symbol: $symbol->getName(),
                path: $symbol->getPath(),
                message: 'ExtensionPoint requires PublicApi.',
            );
        }

        return $violations;
    }
}
