<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation;

use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;

/**
 * Validates a PHP architecture against a collection of rules.
 *
 * Executes registered rules in order and aggregates their violations
 * into a single validation result.
 */
final readonly class ArchitectureValidator
{
    /**
     * @var list<ArchitectureRuleInterface>
     */
    private array $rules;

    /**
     * @param ArchitectureRuleInterface ...$rules
     *     The rules to execute during validation.
     */
    public function __construct(
        ArchitectureRuleInterface ...$rules,
    ) {
        $this->rules = array_values($rules);
    }

    /**
     * Evaluates all registered rules against the symbol index.
     *
     * Reported violations do not interrupt subsequent rule execution.
     *
     * @param PhpSymbolIndex $index The discovered PHP symbols.
     *
     * @return ArchitectureValidationResult The aggregated validation result.
     */
    public function validate(
        PhpSymbolIndex $index,
    ): ArchitectureValidationResult {
        $violations = [];

        foreach ($this->rules as $rule) {
            foreach ($rule->validate($index) as $violation) {
                $violations[] = $violation;
            }
        }

        return new ArchitectureValidationResult($violations);
    }
}
