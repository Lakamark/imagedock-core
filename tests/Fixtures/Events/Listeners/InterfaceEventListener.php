<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use ImageDock\Core\Event\Attributes\AsImageDockListener;
use Psr\EventDispatcher\StoppableEventInterface;

#[AsImageDockListener]
final class InterfaceEventListener
{
    public function __invoke(
        StoppableEventInterface $event,
    ): void {
    }
}
