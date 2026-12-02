<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedInstanceOf
{
    public function supports(object $service): bool
    {
        return $service instanceof
            \ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService;
    }
}
