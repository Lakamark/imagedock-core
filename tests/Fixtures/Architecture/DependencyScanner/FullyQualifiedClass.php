<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedClass
{
    public function getCoreClass(): string
    {
        return \ImageDock\Core\ImageDockCore::class;
    }
}
