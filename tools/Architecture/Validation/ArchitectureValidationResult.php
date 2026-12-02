<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation;

/**
 * Represents the outcome of an architecture validation.
 *
 * Contains all violations reported by the executed rules.
 */
final readonly class ArchitectureValidationResult
{
    /**
     * @param list<ArchitectureViolation> $violations
     *     The violations reported during validation.
     */
    public function __construct(
        private array $violations,
    ) {
    }

    /**
     * Determines whether the architecture passed validation.
     */
    public function isValid(): bool
    {
        return $this->violations === [];
    }

    /**
     * Returns all reported violations in their original order.
     *
     * @return list<ArchitectureViolation>
     */
    public function getViolations(): array
    {
        return $this->violations;
    }
}
