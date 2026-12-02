<?php

namespace ImageDock\Core\DTO\Storage\Naming;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Core\Contracts\Storage\Naming\FileNamerInterface;

#[PublicApi]
class DefaultFileNamer implements FileNamerInterface
{
    public function nameOriginal(string $recordId): string
    {
        return $recordId;
    }

    public function nameVariant(string $recordId, string $variantName): string
    {
        return $variantName;
    }
}
