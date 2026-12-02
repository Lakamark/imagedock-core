<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Core\ImageDockCore;

final class SingleImport
{
    public function getCoreClass(): string
    {
        return ImageDockCore::class;
    }
}
