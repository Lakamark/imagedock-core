<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use ImageDock\Core\Event\Attributes\AsImageDockListener;

#[AsImageDockListener]
final class NonInvokableListener
{
}
