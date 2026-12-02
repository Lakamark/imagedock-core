<?php

declare(strict_types=1);

namespace ImageDock\Tests\Event;

use ArrayObject;
use Closure;
use Countable;
use DateTimeImmutable;
use ImageDock\Core\Event\ListenerValidator;
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use ImageDock\Tests\Support\Event\ParentEventListener;
use ImageDock\Tests\Support\Event\StaticEventListener;
use ImageDock\Tests\Support\Event\StoppableEvent;
use IteratorAggregate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\StoppableEventInterface;
use ReflectionException;
use stdClass;

final class ListenerValidatorTest extends TestCase
{
    /**
     * @throws ReflectionException
     */
    public function testAcceptsListenerWithSelfParameterType(): void
    {
        $event = new class {
            public function listen(self $event): void
            {
            }
        };

        $listener = $event->listen(...);

        $validator = new ListenerValidator();

        $validator->validate($event::class, $listener);

        $this->addToAssertionCount(1);
    }

    /**
     * @throws ReflectionException
     */
    public function testAcceptsListenerWithParentRelativeParameterType(): void
    {
        $event = new stdClass();

        $handler = new class extends stdClass {
            public function listen(parent $event): void
            {
            }
        };

        $listener = $handler->listen(...);

        $validator = new ListenerValidator();

        $validator->validate(stdClass::class, $listener);

        $this->addToAssertionCount(1);
    }

    /**
     * @throws ReflectionException
     */
    public function testResolvesSelfFromInheritedListenerMethod(): void
    {
        $event = new ParentEventListener();

        $handler = new class extends ParentEventListener {
        };

        $listener = [$handler, 'listen'];

        $validator = new ListenerValidator();

        $validator->validate(ParentEventListener::class, $listener);

        $this->addToAssertionCount(1);
    }

    /**
     * @throws ReflectionException
     */
    public function testAcceptsListenerWithNonVoidReturnType(): void
    {
        $event = new stdClass();

        $listener = static function (stdClass $event): bool {
            return false;
        };

        $validator = new ListenerValidator();

        $validator->validate(
            stdClass::class,
            $listener,
        );

        $this->addToAssertionCount(1);
    }

    /**
     * @param class-string $eventClass
     * @throws ReflectionException
     */
    #[DataProvider('incompatibleEventTypesProvider')]
    public function testRejectsIncompatibleEventType(
        string $eventClass,
        Closure $listener,
    ): void {
        $validator = new ListenerValidator();

        $this->expectException(EventInvalidArgumentException::class);

        $validator->validate($eventClass, $listener);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('invalidListenerSignaturesProvider')]
    public function testRejectsInvalidListenerSignature(
        Closure $listener,
    ): void {
        $validator = new ListenerValidator();

        $this->expectException(EventInvalidArgumentException::class);

        $validator->validate(stdClass::class, $listener);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('genericListenersProvider')]
    public function testAcceptsGenericEventParameter(Closure $listener): void
    {
        $event = new stdClass();
        $validator = new ListenerValidator();

        $validator->validate(stdClass::class, $listener);

        $this->addToAssertionCount(1);
    }

    /**
     * @param class-string $eventClass
     * @throws ReflectionException
     */
    #[DataProvider('compatibleEventTypesProvider')]
    public function testAcceptsCompatibleEventType(
        string $eventClass,
        Closure $listener,
    ): void {
        $validator = new ListenerValidator();

        $validator->validate($eventClass, $listener);

        $this->addToAssertionCount(1);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('listenerCallablesProvider')]
    public function testAcceptsListenerCallable(
        callable $listener,
    ): void {
        $validator = new ListenerValidator();

        $validator->validate(stdClass::class, $listener);

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{Closure(object): void}>
     */
    public static function genericListenersProvider(): iterable
    {
        yield 'object parameter' => [
            static function (object $event): void {
            },
        ];

        yield 'mixed parameter' => [
            static function (mixed $event): void {
            },
        ];

        yield 'untyped parameter' => [
            static function ($event): void {
            },
        ];
    }

    /**
     * @return iterable<string, array{Closure}>
     */
    public static function invalidListenerSignaturesProvider(): iterable
    {
        yield 'missing event parameter' => [
            static function (): void {
            },
        ];

        yield 'multiple parameters' => [
            static function (
                stdClass $event,
                ?string $context = null,
            ): void {
            },
        ];

        yield 'parameter passed by reference' => [
            static function (stdClass &$event): void {
            },
        ];

        yield 'variadic parameter' => [
            static function (stdClass ...$events): void {
            },
        ];
    }

    /**
     * @return iterable<string, array{class-string, Closure}>
     */
    public static function incompatibleEventTypesProvider(): iterable
    {
        yield 'incompatible named type' => [
            stdClass::class,
            static function (ArrayObject $event): void {
            },
        ];

        yield 'incompatible union type' => [
            stdClass::class,
            static function (
                ArrayObject|DateTimeImmutable $event,
            ): void {
            },
        ];

        yield 'partially compatible intersection type' => [
            ArrayObject::class,
            static function (
                Countable&StoppableEventInterface $event,
            ): void {
            },
        ];

        yield 'incompatible DNF type' => [
            ArrayObject::class,
            static function (
                (Countable&StoppableEventInterface)|stdClass $event,
            ): void {
            },
        ];
    }

    /**
     * @return iterable<string, array{class-string, Closure}>
     */
    public static function compatibleEventTypesProvider(): iterable
    {
        $childEvent = new class extends stdClass {
        };

        yield 'parent class' => [
            $childEvent::class,
            static function (stdClass $event): void {
            },
        ];

        yield 'compatible interface' => [
            StoppableEvent::class,
            static function (StoppableEventInterface $event): void {
            },
        ];

        yield 'compatible union type' => [
            StoppableEvent::class,
            static function (
                StoppableEventInterface|stdClass $event,
            ): void {
            },
        ];

        yield 'compatible intersection type' => [
            ArrayObject::class,
            static function (
                Countable&IteratorAggregate $event,
            ): void {
            },
        ];

        yield 'compatible DNF type' => [
            ArrayObject::class,
            static function (
                (Countable&IteratorAggregate)|StoppableEventInterface $event,
            ): void {
            },
        ];
    }

    /**
     * @return iterable<string, array{callable}>
     */
    public static function listenerCallablesProvider(): iterable
    {
        yield 'invokable object' => [
            new class {
                public function __invoke(stdClass $event): void
                {
                }
            },
        ];

        $handler = new class {
            public function listen(stdClass $event): void
            {
            }
        };

        yield 'array callable' => [
            [$handler, 'listen'],
        ];

        yield 'static method' => [
            StaticEventListener::class . '::listen',
        ];

        require_once __DIR__ . '/../Support/Event/functions.php';

        yield 'named function' => [
            'ImageDock\\Tests\\Support\\Event\\listenToEvent',
        ];
    }
}
