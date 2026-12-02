<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

enum FullyQualifiedEnumImplements implements \Countable
{
    case Example;

    public function count(): int
    {
        return 1;
    }
}
