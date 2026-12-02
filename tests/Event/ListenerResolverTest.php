<?php

declare(strict_types=1);

namespace ImageDock\Tests\Event;

use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use ImageDock\Tests\Support\Event\EventTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\EventDispatcher\StoppableEventInterface;
use ReflectionException;
use stdClass;

final class ListenerResolverTest extends EventTestCase
{
    /**
     * @param list<class-string> $expectedEventTypes
     * @throws ReflectionException
     */
    #[DataProvider('resolvableEventTypesProvider')]
    public function testResolvesEventTypes(
        object $listener,
        array $expectedEventTypes,
    ): void {
        $resolver = $this->createResolver();

        $this->assertSame(
            $expectedEventTypes,
            $resolver->resolveEventTypes($listener),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsNonInvokableListener(): void
    {
        $listener = $this->createNonInvokableListener();

        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        $resolver->resolveEventTypes($listener);
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsListenerWithoutEventParameter(): void
    {
        $listener = $this->createListenerWithoutParameter();

        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        $this->expectExceptionMessageIs(
            'A listener must declare exactly one event parameter.',
        );

        $resolver->resolveEventTypes($listener);
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsListenerWithoutAttribute(): void
    {
        $listener = $this->createListenerWithoutAttribute();

        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        $this->expectExceptionMessageIs(
            'The listener must declare an ImageDock listener attribute.',
        );

        $resolver->resolve($listener);
    }

    /**
     * @throws ReflectionException
     */
    public function testResolvesSubscriberEventDeclarations(): void
    {
        $subscriber = $this->createValidMultiEventSubscriber();

        $resolver = $this->createResolver();

        $this->assertSame(
            [
                [
                    'eventClasses' => [stdClass::class],
                    'listener' => [$subscriber, 'onCreated'],
                    'priority' => 100,
                ],
                [
                    'eventClasses' => [StoppableEventInterface::class],
                    'listener' => [$subscriber, 'onStoppable'],
                    'priority' => 0,
                ],
            ],
            $resolver->resolve($subscriber),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsConflictingListenerAttributes(): void
    {
        $listener = $this->createConflictingAttributesSubscriber();

        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        $this->expectExceptionMessageIs(
            'A class cannot declare both ImageDock listener and subscriber attributes.',
        );

        $resolver->resolve($listener);
    }

    /**
     * @throws ReflectionException
     */
    public function testRejectsSubscriberWithoutEventDeclarations(): void
    {
        $subscriber = $this->createEmptySubscriber();

        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        $this->expectExceptionMessageIs(
            'A subscriber must declare at least one event.',
        );

        $resolver->resolve($subscriber);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('unresolvableListenerTypesProvider')]
    public function testRejectsUnresolvableEventTypes(
        object $listener,
    ): void {
        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        $this->expectExceptionMessageIs(
            'Unable to resolve the listener event type.',
        );

        $resolver->resolveEventTypes($listener);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('invalidSubscriberMethodsProvider')]
    public function testRejectsInvalidSubscriberMethods(
        object $subscriber,
        ?string $expectedMessage,
    ): void {
        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);

        if ($expectedMessage !== null) {
            $this->expectExceptionMessageIs($expectedMessage);
        }

        $resolver->resolve($subscriber);
    }

    /**
     * @throws ReflectionException
     */
    #[DataProvider('invalidSubscriberDeclarationsProvider')]
    public function testRejectsInvalidSubscriberDeclaration(
        object $subscriber,
        string $expectedMessage,
    ): void {
        $resolver = $this->createResolver();

        $this->expectException(EventInvalidArgumentException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        $resolver->resolve($subscriber);
    }


    /**
     * @return iterable<string, array{object, list<class-string>}>
     */
    public static function resolvableEventTypesProvider(): iterable
    {
        yield 'concrete class' => [
            self::createConcreteEventListener(),
            [stdClass::class],
        ];

        yield 'interface' => [
            self::createInterfaceEventListener(),
            [StoppableEventInterface::class],
        ];

        yield 'union' => [
            self::createUnionEventListener(),
            [stdClass::class, StoppableEventInterface::class],
        ];
    }

    /**
     * @return iterable<string, array{object, string|null}>
     */
    public static function invalidSubscriberMethodsProvider(): iterable
    {
        yield 'unknown method' => [
            self::createInvalidSubscriberWithUnknownMethod(),
            'Subscriber method "onUnknown" must be callable.',
        ];

        yield 'magic call' => [
            self::createInvalidSubscriberWithMagicCall(),
            null,
        ];

        yield 'private method with magic call' => [
            self::createInvalidSubscriberWithPrivateMethod(),
            null,
        ];
    }

    /**
     * @return iterable<string, array{object}>
     */
    public static function unresolvableListenerTypesProvider(): iterable
    {
        yield 'untyped parameter' => [
            self::createUntypedEventListener(),
        ];

        yield 'mixed parameter' => [
            self::createMixedEventListener(),
        ];

        yield 'object parameter' => [
            self::createObjectEventListener(),
        ];

        yield 'scalar parameter' => [
            self::createScalarEventListener(),
        ];

        yield 'union containing a scalar' => [
            self::createScalarUnionEventListener(),
        ];

        yield 'intersection type' => [
            self::createIntersectionEventListener(),
        ];

        yield 'disjunctive normal form type' => [
            self::createDnfEventListener(),
        ];
    }

    /**
     * @return iterable<string, array{object, string}>
     */
    public static function invalidSubscriberDeclarationsProvider(): iterable
    {
        yield 'missing event' => [
            self::createSubscriberWithoutEventDeclaration(),
            'Subscriber declaration must contain an event type.',
        ];

        yield 'missing method' => [
            self::createSubscriberWithoutMethodDeclaration(),
            'Subscriber declaration must contain a method name.',
        ];

        yield 'invalid event type' => [
            self::createSubscriberWithInvalidEventType(),
            'Subscriber event type must be a non-empty string.',
        ];

        yield 'empty event' => [
            self::createSubscriberWithEmptyEvent(),
            'Subscriber event type must be a non-empty string.',
        ];

        yield 'invalid method type' => [
            self::createSubscriberWithInvalidMethodType(),
            'Subscriber method name must be a non-empty string.',
        ];

        yield 'empty method' => [
            self::createSubscriberWithEmptyMethod(),
            'Subscriber method name must be a non-empty string.',
        ];

        yield 'invalid priority type' => [
            self::createSubscriberWithInvalidPriorityType(),
            'Subscriber priority must be an integer.',
        ];

        yield 'null priority' => [
            self::createSubscriberWithNullPriority(),
            'Subscriber priority must be an integer.',
        ];

        yield 'non-array declaration' => [
            self::createSubscriberWithNonArrayDeclaration(),
            'Subscriber declaration must be an array.',
        ];
    }
}
