<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedStaticPropertyFetch
{
    public function getDateErrors(): int
    {
        return \ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService::$counter;
    }
}
