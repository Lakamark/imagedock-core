<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

abstract class FullyQualifiedDnfType
{
    /**
     * @return (\Countable&\Iterator)|\ArrayObject<int, string>
     */
    abstract public function getCollection(): (\Countable&\Iterator)|\ArrayObject;
}
