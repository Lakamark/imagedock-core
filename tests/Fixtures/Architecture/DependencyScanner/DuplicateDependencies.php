<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService;

final class DuplicateDependencies
{
    public function createService(): ExampleService
    {
        return new ExampleService();
    }
}
