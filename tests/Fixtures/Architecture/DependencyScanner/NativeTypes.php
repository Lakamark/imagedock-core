<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\DependencyScanner;

abstract class NativeTypes
{
    public string $name;

    public ?int $counter = null;

    abstract public function process(
        string $value,
        int|float $number,
        bool $enabled,
        mixed $data,
        object $context,
        callable $operation,
    ): string|false;
}
