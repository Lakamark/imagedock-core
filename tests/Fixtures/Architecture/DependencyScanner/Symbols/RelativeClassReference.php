<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols;

final class RelativeClassReference
{
    public function createService(): object
    {
        return new ExampleService();
    }
}
