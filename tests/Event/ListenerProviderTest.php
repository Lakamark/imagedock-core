<?php

declare(strict_types=1);

namespace ImageDock\Tests\Event;

use ArrayObject;
use Closure;
use Countable;
use ImageDock\Core\Event\Attributes\AsImageDockListener;
use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use ImageDock\Tests\Support\Event\EventTestCase;
use ImageDock\Tests\Support\Event\ExampleTrait;
use ImageDock\Tests\Support\Event\StoppableEvent;
use IteratorAggregate;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\EventDispatcher\StoppableEventInterface;
use ReflectionException;
use stdClass;

final class ListenerProviderTest extends EventTestCase
{
    /**
     * @throws ReflectionException
     */
    public function testReturnsRegisteredListenerForEvent(): void
    {
        $event = new stdClass();
        $listener = $this->createListener();
        $provider = new ListenerProvider();

        $provider->addListener(stdClass::class, $listener);

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsMultipleListenersInRegistrationOrder(): void
    {
        $event = new stdClass();

        $firstListener = $this->createListener();
        $secondListener = $this->createListener();
        $thirdListener = $this->createListener();

        $provider = new ListenerProvider();

        $provider->addListener(stdClass::class, $firstListener);
        $provider->addListener(stdClass::class, $secondListener);
        $provider->addListener(stdClass::class, $thirdListener);

        $this->assertSame(
            [$firstListener, $secondListener, $thirdListener],
            $this->resolveListeners($provider, $event),
        );
    }

    public function testReturnsNoListenersWhenNoneAreRegistered(): void
    {
        $event = new stdClass();
        $provider = new ListenerProvider();

        $this->assertSame(
            [],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsOnlyListenersMatchingEventType(): void
    {
        $event = new stdClass();

        $matchingListener = $this->createListener();
        $unrelatedListener = $this->createListener();

        $provider = new ListenerProvider();

        $provider->addListener(stdClass::class, $matchingListener);
        $provider->addListener(ArrayObject::class, $unrelatedListener);

        $this->assertSame(
            [$matchingListener],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsListenersRegisteredForParentClass(): void
    {
        $event = new class extends stdClass {
        };

        $listener = $this->createListener();

        $provider = new ListenerProvider();

        $provider->addListener(stdClass::class, $listener);

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsListenersRegisteredForInterface(): void
    {
        $event = new StoppableEvent();
        $listener = $this->createListener();

        $provider = new ListenerProvider();

        $provider->addListener(
            StoppableEventInterface::class,
            $listener,
        );

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsListenersInDescendingPriorityOrder(): void
    {
        $event = new stdClass();

        $lowPriorityListener = $this->createListener();
        $defaultPriorityListener = $this->createListener();
        $highPriorityListener = $this->createListener();

        $provider = new ListenerProvider();

        $provider->addListener(
            stdClass::class,
            $lowPriorityListener,
            priority: -100,
        );

        $provider->addListener(
            stdClass::class,
            $defaultPriorityListener,
        );

        $provider->addListener(
            stdClass::class,
            $highPriorityListener,
            priority: 100,
        );

        $this->assertSame(
            [
                $highPriorityListener,
                $defaultPriorityListener,
                $lowPriorityListener,
            ],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testPreservesRegistrationOrderAcrossMatchingEventTypes(): void
    {
        $event = new StoppableEvent();

        $firstListener = $this->createListener();
        $secondListener = $this->createListener();
        $thirdListener = $this->createListener();

        $provider = new ListenerProvider();

        $provider->addListener(
            StoppableEventInterface::class,
            $firstListener,
        );

        $provider->addListener(
            StoppableEvent::class,
            $secondListener,
        );

        $provider->addListener(
            StoppableEventInterface::class,
            $thirdListener,
        );

        $this->assertSame(
            [
                $firstListener,
                $secondListener,
                $thirdListener,
            ],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsListenerWithIncompatibleEventParameter(): void
    {
        $provider = new ListenerProvider();

        $listener = static function (ArrayObject $event): void {
        };

        $this->expectException(EventInvalidArgumentException::class);

        $provider->addListener(
            stdClass::class,
            $listener, // @phpstan-ignore argument.type (Intentionally incompatible listener.)
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testAcceptsListenerWithCompatibleDnfType(): void
    {
        $event = new ArrayObject();

        $listener = static function (
            (Countable&IteratorAggregate)|StoppableEventInterface $event,
        ): void {
        };

        $provider = new ListenerProvider();

        $provider->addListener(
            ArrayObject::class,
            $listener,
        );

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testAcceptsListenerAsArrayCallable(): void
    {
        $event = new stdClass();

        $handler = new class {
            public function listen(stdClass $event): void
            {
            }
        };

        $listener = [$handler, 'listen'];

        $provider = new ListenerProvider();

        $provider->addListener(
            stdClass::class,
            $listener,
        );

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, $event),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRegistersListenerForMultipleEventTypes(): void
    {
        $provider = new ListenerProvider();
        $listener = $this->createListener();

        $provider->addListenerForEvents(
            [stdClass::class, StoppableEventInterface::class],
            $listener,
        );

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, new stdClass()),
        );

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, new StoppableEvent()),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testReturnsListenerOnlyOnceWhenMultipleEventTypesMatch(): void
    {
        $provider = new ListenerProvider();
        $listener = $this->createListener();

        $provider->addListenerForEvents(
            [
                StoppableEvent::class,
                StoppableEventInterface::class,
            ],
            $listener,
        );

        $this->assertSame(
            [$listener],
            $this->resolveListeners(
                $provider,
                new StoppableEvent(),
            ),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotRegisterListenerWhenAnEventTypeIsInvalid(): void
    {
        $provider = new ListenerProvider();
        $listener = $this->createListener();

        try {
            $provider->addListenerForEvents(
            // @phpstan-ignore argument.type (Intentionally invalid event type.)
                [
                    stdClass::class,
                    'UnknownEvent',
                ],
                $listener,
            );

            $this->fail('Expected EventInvalidArgumentException.');
        } catch (EventInvalidArgumentException) {
            $this->assertSame(
                [],
                $this->resolveListeners($provider, new stdClass()),
            );
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsEmptyEventTypeList(): void
    {
        $provider = new ListenerProvider();

        $this->expectException(
            EventInvalidArgumentException::class,
        );

        $this->expectExceptionMessageIs(
            'At least one event type must be provided.',
        );

        $provider->addListenerForEvents(
            [],
            $this->createListener(),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRegistersAttributedListener(): void
    {
        $provider = new ListenerProvider();

        $listener = new #[AsImageDockListener] class {
            public function __invoke(stdClass $event): void
            {
            }
        };

        $provider->register($listener);

        $this->assertSame(
            [$listener],
            $this->resolveListeners($provider, new stdClass()),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRespectsAttributedListenerPriority(): void
    {
        $provider = new ListenerProvider();

        $lowPriorityListener = new #[AsImageDockListener(priority: -100)] class {
            public function __invoke(stdClass $event): void
            {
            }
        };

        $highPriorityListener = new #[AsImageDockListener(priority: 100)] class {
            public function __invoke(stdClass $event): void
            {
            }
        };

        $provider->register($lowPriorityListener);
        $provider->register($highPriorityListener);

        $this->assertSame(
            [$highPriorityListener, $lowPriorityListener],
            $this->resolveListeners($provider, new stdClass()),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotPartiallyRegisterInvalidSubscriber(): void
    {
        $provider = new ListenerProvider();

        $subscriber = new #[AsImageDockSubscriber(events: [
            [
                'event' => stdClass::class,
                'method' => 'onCreated',
            ],
            [
                'event' => StoppableEventInterface::class,
                'method' => 'onStoppable',
            ],
        ])] class {
            public function onCreated(stdClass $event): void
            {
            }

            public function onStoppable(string $event): void
            {
            }
        };

        try {
            $provider->register($subscriber);

            $this->fail('Expected EventInvalidArgumentException.');
        } catch (EventInvalidArgumentException) {
            $this->assertSame(
                [],
                $this->resolveListeners($provider, new stdClass()),
            );
        }
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('invalidEventTypesProvider')]
    public function testRejectsInvalidEventType(string $eventType): void
    {
        $provider = new ListenerProvider();

        $this->expectException(EventInvalidArgumentException::class);

        $provider->addListener(
            $eventType, // @phpstan-ignore argument.type (Intentionally invalid event type.)
            $this->createListener(),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidEventTypesProvider(): iterable
    {
        yield 'unknown class' => [
            'ImageDock\\Tests\\Event\\UnknownEvent',
        ];

        yield 'empty string' => [''];

        yield 'whitespace' => [' '];

        yield 'scalar string' => ['string'];

        yield 'scalar integer' => ['int'];

        yield 'array type' => ['array'];

        yield 'object type' => ['object'];

        yield 'trait' => [ExampleTrait::class];
    }

    /**
     * @return Closure(object): void
     */
    private function createListener(): Closure
    {
        return static function (object $event): void {
        };
    }

    /**
     * @return list<callable>
     */
    private function resolveListeners(
        ListenerProvider $provider,
        object $event,
    ): array {
        return iterator_to_array(
            $provider->getListenersForEvent($event),
            false,
        );
    }
}
