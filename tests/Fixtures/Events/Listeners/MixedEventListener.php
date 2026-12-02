<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

final class MixedEventListener
{
    public function __invoke(mixed $event): void
    {
    }
}
