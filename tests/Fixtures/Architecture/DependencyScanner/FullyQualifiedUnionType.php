<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

abstract class FullyQualifiedUnionType
{
    abstract public function getDate(): \DateTimeImmutable|\DateTime;
}
