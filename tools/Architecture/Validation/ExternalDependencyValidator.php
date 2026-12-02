<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation;

use ImageDock\Tools\Architecture\Discovery\PhpDependencyScanner;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;

/**
 * Validates external PHP source files against the architecture
 * of ImageDock Core.
 */
final readonly class ExternalDependencyValidator
{
    /**
     * @var list<ExternalDependencyRuleInterface>
     */
    private array $rules;

    /**
     * @param PhpDependencyScanner $scanner The dependency scanner.
     * @param ExternalDependencyRuleInterface ...$rules The validation rules.
     */
    public function __construct(
        private PhpDependencyScanner $scanner,
        ExternalDependencyRuleInterface ...$rules,
    ) {
        $this->rules = array_values($rules);
    }

    /**
     * Scans external source files and aggregates violations
     * produced by the registered rules.
     *
     * Files are processed in the supplied order, and each rule
     * is executed in its registration order.
     *
     * @param PhpSymbolIndex $index The Core symbol index.
     * @param list<string> $paths The external source file paths.
     *
     * @return ArchitectureValidationResult The aggregated validation result.
     *
     * @throws SourceFileReadException
     * @throws SourceFileParseException
     */
    public function validate(
        PhpSymbolIndex $index,
        array $paths,
    ): ArchitectureValidationResult {
        $violations = [];

        foreach ($paths as $path) {
            $dependencies = $this->scanner->scan($path);

            foreach ($this->rules as $rule) {
                foreach ($rule->validate($index, $dependencies, $path) as $violation) {
                    $violations[] = $violation;
                }
            }
        }

        return new ArchitectureValidationResult($violations);
    }
}
