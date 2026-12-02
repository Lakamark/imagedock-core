<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

use stdClass;

final class ScalarUnionEventListener
{
    public function __invoke(stdClass|string $event): void
    {
    }
}
