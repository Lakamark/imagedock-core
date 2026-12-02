<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

abstract class FullyQualifiedIntersectionType
{
    abstract public function getCollection(): \Countable&\Iterator;
}
