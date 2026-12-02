<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedClosureReturnType
{
    public function execute(): void
    {
        $operation = static function (): \DateTimeImmutable {
            throw new \RuntimeException('Not implemented.');
        };

        $operation();
    }
}
