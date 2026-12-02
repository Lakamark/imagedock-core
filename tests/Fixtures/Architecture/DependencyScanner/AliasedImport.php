<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Core\ImageDockCore as Core;

final class AliasedImport
{
    public function getCoreClass(): string
    {
        return Core::class;
    }
}
