<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Validation;

/**
 * Represents a violation detected by an architectural rule.
 */
final readonly class ArchitectureViolation
{
    public function __construct(
        private string $rule,
        private string $symbol,
        private string $path,
        private string $message,
    ) {
    }

    public function getRule(): string
    {
        return $this->rule;
    }

    public function getSymbol(): string
    {
        return $this->symbol;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
