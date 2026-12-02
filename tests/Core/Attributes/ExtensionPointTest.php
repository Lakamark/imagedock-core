<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Attributes;

use Attribute;
use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Tests\Support\AttributeTestCase;
use ReflectionException;

final class ExtensionPointTest extends AttributeTestCase
{
    /**
     * @throws ReflectionException
     */
    public function testExtensionPointIsAClassAttribute(): void
    {
        $this->assertAttributeFlags(
            ExtensionPoint::class,
            Attribute::TARGET_CLASS,
        );
    }
}
