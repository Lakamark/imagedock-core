<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use Countable;
use Iterator;
use stdClass;

final class DnfEventListener
{
    public function __invoke((Countable&Iterator)|stdClass $event): void
    {
    }
}
