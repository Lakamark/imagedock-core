<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Events\Listeners;

final class UntypedEventListener
{
    /**
     * @param mixed $event
     */
    public function __invoke($event): void
    {
    }
}
