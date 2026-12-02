<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedStaticCall
{
    /**
     * Returns the available built-in engine names.
     *
     * @return list<string> The built-in engine names.
     */
    public function getEngineNames(): array
    {
        return \ImageDock\Core\Application\ImageDockApplication::getBuiltInEngineNames();
    }
}
