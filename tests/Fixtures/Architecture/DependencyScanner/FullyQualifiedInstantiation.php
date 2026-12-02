<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedInstantiation
{
    public function createService(): object
    {
        return new \ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService();
    }
}
