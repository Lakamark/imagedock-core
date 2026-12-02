<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

abstract class FullyQualifiedReturnType
{
    public function getService(): ?\ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService
    {
        return null;
    }
}
