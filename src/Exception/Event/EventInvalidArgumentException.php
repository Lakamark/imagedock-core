<?php

declare(strict_types=1);

namespace ImageDock\Core\Exception\Event;

use ImageDock\Core\Attributes\PublicApi;
use InvalidArgumentException;

/**
 * Thrown when an invalid argument is provided to the event system.
 *
 * Allows consuming applications to handle invalid event registration
 * and configuration independently of other argument errors.
 */
#[PublicApi]
final class EventInvalidArgumentException extends InvalidArgumentException
{
}
