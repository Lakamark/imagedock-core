<?php

declare(strict_types=1);

namespace ImageDock\Tests\Fixtures\Architecture\AttributeScanner;

use ImageDock\Core\Attributes\PublicApi;

#[PublicApi]
final readonly class PublicSignatureService
{
    public function __construct(
        private InternalService $service,
    ) {
    }

    public function hasService(): int
    {
        return spl_object_id($this->service);
    }
}
