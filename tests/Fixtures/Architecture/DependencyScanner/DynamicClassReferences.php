<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class DynamicClassReferences
{
    /**
     * @param class-string $className The class to instantiate.
     */
    public function create(string $className): object
    {
        return new $className();
    }

    /**
     * @param class-string $className The class to check.
     */
    public function supports(object $instance, string $className): bool
    {
        return $instance instanceof $className;
    }
}
