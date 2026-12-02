<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use ImageDock\Core\Event\Attributes\AsImageDockListener;
use Psr\EventDispatcher\StoppableEventInterface;
use stdClass;

#[AsImageDockListener]
final class UnionEventListener
{
    public function __invoke(
        stdClass|StoppableEventInterface $event,
    ): void {
    }
}
