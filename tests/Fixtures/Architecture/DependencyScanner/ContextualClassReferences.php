<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

class ContextualClassReferences extends \RuntimeException
{
    final public function __construct()
    {
        parent::__construct();
    }

    public function createSelf(): self
    {
        return new self();
    }

    public function createStatic(): static
    {
        return new static();
    }

    public function createParent(): parent
    {
        return new parent();
    }
}
