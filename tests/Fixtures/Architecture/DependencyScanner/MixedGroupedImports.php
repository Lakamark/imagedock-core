<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\{
    ExampleService,
    function exampleFunction,
    const EXAMPLE_VALUE,
};

final class MixedGroupedImports
{
    public function getClass(): string
    {
        return ExampleService::class;
    }

    public function getValue(): int
    {
        return exampleFunction() + EXAMPLE_VALUE;
    }
}
