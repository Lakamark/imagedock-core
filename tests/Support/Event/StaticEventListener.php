<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support\Event;

use stdClass;

final class StaticEventListener
{
    public static function listen(stdClass $event): void
    {
    }
}
