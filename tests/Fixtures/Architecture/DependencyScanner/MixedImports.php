<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

use ImageDock\Core\{
    Application\ImageDockApplication,
    ImageDockCore,
};
use DateTimeImmutable;

use function strlen;

use const PHP_VERSION;

final class MixedImports
{
    /**
     * @return list<class-string>
     */
    public function getClasses(): array
    {
        return [
            ImageDockApplication::class,
            ImageDockCore::class,
            DateTimeImmutable::class,
        ];
    }

    public function getVersionLength(): int
    {
        return strlen(PHP_VERSION);
    }
}
