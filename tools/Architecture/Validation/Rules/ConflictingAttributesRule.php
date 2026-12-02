<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation\Rules;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureRuleInterface;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;

/**
 * Prevents contradictory architectural classifications.
 */
final class ConflictingAttributesRule implements ArchitectureRuleInterface
{
    /**
     * Reports symbols classified as both internal and public.
     *
     * @return list<ArchitectureViolation>
     */
    public function validate(PhpSymbolIndex $index): array
    {
        $violations = [];

        foreach ($index->all() as $symbol) {
            if (
                !$symbol->hasAttribute(Internal::class)
                || !$symbol->hasAttribute(PublicApi::class)
            ) {
                continue;
            }

            $violations[] = new ArchitectureViolation(
                rule: 'classification.conflict',
                symbol: $symbol->getName(),
                path: $symbol->getPath(),
                message: 'Internal and PublicApi cannot be combined.',
            );
        }

        return $violations;
    }
}
