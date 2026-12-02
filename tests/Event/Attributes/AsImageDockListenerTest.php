<?php

declare(strict_types=1);

namespace ImageDock\Tests\Event\Attributes;

use Attribute;
use ImageDock\Core\Event\Attributes\AsImageDockListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

final class AsImageDockListenerTest extends TestCase
{
    public function testHasDefaultPriority(): void
    {
        $attribute = new AsImageDockListener();

        $this->assertSame(0, $attribute->priority);
    }

    public function testCanBeDiscoveredThroughReflection(): void
    {
        $listener = new #[AsImageDockListener(priority: 100)] class {
            public function __invoke(stdClass $event): void
            {
            }
        };

        $reflection = new ReflectionClass($listener);

        $attributes = $reflection->getAttributes(
            AsImageDockListener::class,
        );

        $this->assertCount(1, $attributes);

        $attribute = $attributes[0]->newInstance();

        $this->assertInstanceOf(
            AsImageDockListener::class,
            $attribute,
        );

        $this->assertSame(100, $attribute->priority);
    }

    public function testIsNonRepeatableClassAttribute(): void
    {
        $reflection = new ReflectionClass(
            AsImageDockListener::class,
        );

        $attributes = $reflection->getAttributes(
            Attribute::class,
        );

        $this->assertCount(1, $attributes);

        $attribute = $attributes[0]->newInstance();

        $this->assertSame(
            Attribute::TARGET_CLASS,
            $attribute->flags,
        );
    }

    #[DataProvider('prioritiesProvider')]
    public function testAcceptsCustomPriority(int $priority): void
    {
        $attribute = new AsImageDockListener(priority: $priority);

        $this->assertSame($priority, $attribute->priority);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function prioritiesProvider(): iterable
    {
        yield 'positive priority' => [100];

        yield 'negative priority' => [-100];

        yield 'zero priority' => [0];
    }
}
