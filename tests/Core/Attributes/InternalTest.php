<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Attributes;

use Attribute;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Tests\Support\AttributeTestCase;
use ReflectionException;

final class InternalTest extends AttributeTestCase
{
    /**
     * @throws ReflectionException
     */
    public function testInternalIsAClassAttribute(): void
    {
        $this->assertAttributeFlags(
            Internal::class,
            Attribute::TARGET_CLASS,
        );
    }
}
