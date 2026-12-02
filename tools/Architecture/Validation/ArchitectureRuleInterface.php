<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation;

use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;

/**
 * Defines a rule used to validate the architecture of a PHP codebase.
 *
 * Implementations inspect discovered symbols and report architectural
 * violations without modifying the source files or the symbol index.
 */
interface ArchitectureRuleInterface
{
    /**
     * Evaluates the architecture against this rule.
     *
     * @param PhpSymbolIndex $index The discovered PHP symbols.
     *
     * @return list<ArchitectureViolation> The detected violations.
     */
    public function validate(PhpSymbolIndex $index): array;
}
