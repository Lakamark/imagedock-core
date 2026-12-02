<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events;

use ImageDock\Core\Event\Attributes\AsImageDockListener;

#[AsImageDockListener]
final class ListenerWithoutParameter
{
    public function __invoke(): void
    {
    }
}
