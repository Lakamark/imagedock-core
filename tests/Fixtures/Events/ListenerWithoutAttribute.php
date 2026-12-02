<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events;

use stdClass;

final class ListenerWithoutAttribute
{
    public function __invoke(stdClass $event): void
    {
    }
}
