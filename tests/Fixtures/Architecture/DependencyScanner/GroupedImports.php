<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Core\{
    Application\ImageDockApplication,
    ImageDockCore,
};

final class GroupedImports
{
    /**
     * @return list<class-string>
     */
    public function getClasses(): array
    {
        return [
            ImageDockApplication::class,
            ImageDockCore::class,
        ];
    }
}
