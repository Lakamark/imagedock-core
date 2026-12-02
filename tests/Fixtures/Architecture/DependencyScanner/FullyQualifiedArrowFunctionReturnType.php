<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedArrowFunctionReturnType
{
    public function execute(): void
    {
        $operation = static fn (): \DateTimeImmutable =>
        throw new \RuntimeException('Not implemented.');

        $operation();
    }
}
