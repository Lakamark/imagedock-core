<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

final class ObjectEventListener
{
    public function __invoke(object $event): void
    {
    }
}
