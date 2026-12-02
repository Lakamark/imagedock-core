<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols as Services;

final class NamespaceAlias
{
    public function createService(): Services\ExampleService
    {
        return new Services\ExampleService();
    }
}
