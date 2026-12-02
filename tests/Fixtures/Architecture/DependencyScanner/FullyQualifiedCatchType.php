<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

final class FullyQualifiedCatchType
{
    public function execute(callable $operation): bool
    {
        try {
            $operation();

            return true;
        } catch (\RuntimeException | \LogicException) {
            return false;
        }
    }
}
