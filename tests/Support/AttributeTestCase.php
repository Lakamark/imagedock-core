<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support;

use Attribute;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionException;

abstract class AttributeTestCase extends TestCase
{
    /**
     * Asserts that an attribute declares the expected target flags.
     *
     * @param class-string $attributeClass The attribute class.
     * @param int $expectedFlags The expected attribute flags.
     * @throws ReflectionException
     */
    protected function assertAttributeFlags(
        string $attributeClass,
        int $expectedFlags,
    ): void {
        $reflection = new ReflectionClass($attributeClass);
        $attributes = $reflection->getAttributes(Attribute::class);

        $this->assertCount(1, $attributes);

        $attribute = $attributes[0]->newInstance();

        $this->assertSame($expectedFlags, $attribute->flags);
    }
}
