<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use ImageDock\Core\Event\Attributes\AsImageDockListener;
use stdClass;

#[AsImageDockListener]
final class ConcreteEventListener
{
    public function __invoke(stdClass $event): void
    {
    }
}
