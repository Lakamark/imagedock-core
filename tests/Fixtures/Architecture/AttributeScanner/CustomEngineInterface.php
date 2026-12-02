<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\AttributeScanner;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;

#[PublicApi]
#[ExtensionPoint]
interface CustomEngineInterface
{
}
