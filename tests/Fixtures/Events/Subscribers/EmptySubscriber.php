<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Subscribers;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;

#[AsImageDockSubscriber(events: [])]
final class EmptySubscriber
{
}
