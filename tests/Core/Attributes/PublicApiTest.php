<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Attributes;

use Attribute;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tests\Support\AttributeTestCase;
use ReflectionException;

final class PublicApiTest extends AttributeTestCase
{
    /**
     * @throws ReflectionException
     */
    public function testPublicApiIsAClassAttribute(): void
    {
        $this->assertAttributeFlags(
            PublicApi::class,
            Attribute::TARGET_CLASS,
        );
    }
}
