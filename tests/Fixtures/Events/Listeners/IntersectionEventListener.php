<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use Countable;
use Iterator;

final class IntersectionEventListener
{
    public function __invoke(Countable&Iterator $event): void
    {
    }
}
