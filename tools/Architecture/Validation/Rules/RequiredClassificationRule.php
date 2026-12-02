<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation\Rules;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureRuleInterface;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;

/**
 * Requires every symbol to declare an architectural classification.
 */
final class RequiredClassificationRule implements ArchitectureRuleInterface
{
    /**
     * Reports symbols without an internal or public API classification.
     *
     * @return list<ArchitectureViolation>
     */
    public function validate(PhpSymbolIndex $index): array
    {
        $violations = [];

        foreach ($index->all() as $symbol) {
            if (
                $symbol->hasAttribute(Internal::class)
                || $symbol->hasAttribute(PublicApi::class)
            ) {
                continue;
            }

            $violations[] = new ArchitectureViolation(
                rule: 'classification.required',
                symbol: $symbol->getName(),
                path: $symbol->getPath(),
                message: 'The symbol must declare Internal or PublicApi.',
            );
        }

        return $violations;
    }
}
