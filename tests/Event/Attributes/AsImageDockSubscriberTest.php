<?php

declare(strict_types=1);

namespace ImageDock\Tests\Event\Attributes;

use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\StoppableEventInterface;
use ReflectionClass;
use stdClass;

final class AsImageDockSubscriberTest extends TestCase
{
    public function testStoresEventDeclarations(): void
    {
        $events = [
            [
                'event' => stdClass::class,
                'method' => 'onCreated',
                'priority' => 100,
            ],
            [
                'event' => StoppableEventInterface::class,
                'method' => 'onStoppable',
            ],
        ];

        $attribute = new AsImageDockSubscriber(events: $events);

        $this->assertSame($events, $attribute->events);
    }

    public function testCanBeUsedAsClassAttribute(): void
    {
        $subscriber = new #[AsImageDockSubscriber(events: [
            [
                'event' => stdClass::class,
                'method' => 'onCreated',
                'priority' => 100,
            ],
        ])] class {
            public function onCreated(stdClass $event): void
            {
            }
        };

        $reflection = new ReflectionClass($subscriber);
        $attributes = $reflection->getAttributes(
            AsImageDockSubscriber::class,
        );

        $this->assertCount(1, $attributes);

        $attribute = $attributes[0]->newInstance();

        $this->assertInstanceOf(
            AsImageDockSubscriber::class,
            $attribute,
        );

        $this->assertSame(
            [
                [
                    'event' => stdClass::class,
                    'method' => 'onCreated',
                    'priority' => 100,
                ],
            ],
            $attribute->events,
        );
    }
}
