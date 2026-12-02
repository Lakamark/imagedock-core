<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation\Rules;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureRuleInterface;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;

/**
 * Prevents public API symbols from exposing internal types
 * through their public and protected signatures.
 */
final class PublicApiBoundaryRule implements ArchitectureRuleInterface
{
    /**
     * Validates the public API boundaries of the indexed symbols.
     *
     * @return list<ArchitectureViolation>
     */
    public function validate(PhpSymbolIndex $index): array
    {
        $violations = [];

        foreach ($index->all() as $symbol) {
            if (!$symbol->hasAttribute(PublicApi::class)) {
                continue;
            }

            foreach ($symbol->getPublicSignatureReferences() as $reference) {
                $target = $index->get($reference);

                if ($target === null || !$target->hasAttribute(Internal::class)) {
                    continue;
                }

                $violations[] = new ArchitectureViolation(
                    rule: 'boundary.public_api',
                    symbol: $symbol->getName(),
                    path: $symbol->getPath(),
                    message: sprintf(
                        'The public API must not expose the internal symbol "%s".',
                        $target->getName(),
                    ),
                );
            }
        }

        return $violations;
    }
}
