<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

abstract class FullyQualifiedParameterType
{
    abstract public function setService(
        \ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService $service,
    ): void;
}
