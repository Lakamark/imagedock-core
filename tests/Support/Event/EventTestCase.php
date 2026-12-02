<?php

declare(strict_types=1);

namespace ImageDock\Tests\Support\Event;

use ImageDock\Tests\Fixtures\Events\Listeners\RecordingListener;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithEmptyEvent;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithEmptyMethod;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithMethodType;
use ImageDock\Tests\Fixtures\Events\Listeners\ConcreteEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\DnfEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\InterfaceEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\IntersectionEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\MixedEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\NonInvokableListener;
use ImageDock\Tests\Fixtures\Events\Listeners\ObjectEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\ScalarEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\ScalarUnionEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\UnionEventListener;
use ImageDock\Tests\Fixtures\Events\Listeners\UntypedEventListener;
use ImageDock\Tests\Fixtures\Events\Subscribers\ConflictingAttributesSubscriber;
use ImageDock\Tests\Fixtures\Events\Subscribers\EmptySubscriber;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithEventType;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithMagicCall;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithNonArrayDeclaration;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithNullPriority;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithoutEvent;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithoutMethod;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithPriorityType;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithPrivateMethod;
use ImageDock\Tests\Fixtures\Events\Subscribers\InvalidSubscriberWithUnknownMethod;
use ImageDock\Tests\Fixtures\Events\Subscribers\RecordingSubscriber;
use ImageDock\Tests\Fixtures\Events\Subscribers\ValidMultiEventSubscriber;
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerResolver;
use ImageDock\Tests\Fixtures\Events\ListenerWithoutAttribute;
use ImageDock\Tests\Fixtures\Events\ListenerWithoutParameter;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\ListenerProviderInterface;

abstract class EventTestCase extends TestCase
{
    /**
     * @param list<callable(object): mixed> $listeners
     * @throws Exception
     */
    protected function createDispatcher(
        object $event,
        array $listeners = [],
    ): EventDispatcher {
        $provider = $this->createMock(ListenerProviderInterface::class);

        $provider
            ->expects($this->once())
            ->method('getListenersForEvent')
            ->with($this->identicalTo($event))
            ->willReturn($listeners);

        return new EventDispatcher($provider);
    }

    /**
     * Creates a listener resolver for event tests.
     *
     * @return ListenerResolver The listener resolver.
     */
    protected function createResolver(): ListenerResolver
    {
        return new ListenerResolver();
    }

    /**
     * Creates a subscriber with a missing event declaration.
     *
     * @return InvalidSubscriberWithoutEvent
     */
    protected static function createSubscriberWithoutEventDeclaration(): InvalidSubscriberWithoutEvent
    {
        return new InvalidSubscriberWithoutEvent();
    }

    /**
     * Creates the non invokable listener fixture.
     */
    protected function createNonInvokableListener(): NonInvokableListener
    {
        return new NonInvokableListener();
    }

    /**
     * Creates the listener without parameter fixture.
     */
    protected function createListenerWithoutParameter(): ListenerWithoutParameter
    {
        return new ListenerWithoutParameter();
    }

    /**
     * Creates the listener without attribute fixture.
     */
    protected function createListenerWithoutAttribute(): ListenerWithoutAttribute
    {
        return new ListenerWithoutAttribute();
    }

    /**
     * Creates the valid multi event subscriber fixture.
     */
    protected function createValidMultiEventSubscriber(): ValidMultiEventSubscriber
    {
        return new ValidMultiEventSubscriber();
    }

    /**
     * Creates the conflicting attributes subscriber fixture.
     */
    protected function createConflictingAttributesSubscriber(): ConflictingAttributesSubscriber
    {
        return new ConflictingAttributesSubscriber();
    }

    /**
     * Creates the empty subscriber fixture.
     */
    protected function createEmptySubscriber(): EmptySubscriber
    {
        return new EmptySubscriber();
    }

    /**
     * Creates the concrete event listener fixture.
     */
    protected static function createConcreteEventListener(): ConcreteEventListener
    {
        return new ConcreteEventListener();
    }

    /**
     * Creates the interface event listener fixture.
     */
    protected static function createInterfaceEventListener(): InterfaceEventListener
    {
        return new InterfaceEventListener();
    }

    /**
     * Creates the union event listener fixture.
     */
    protected static function createUnionEventListener(): UnionEventListener
    {
        return new UnionEventListener();
    }

    /**
     * Creates the invalid subscriber with unknown method fixture.
     */
    protected static function createInvalidSubscriberWithUnknownMethod(): InvalidSubscriberWithUnknownMethod
    {
        return new InvalidSubscriberWithUnknownMethod();
    }

    /**
     * Creates the invalid subscriber with magic call fixture.
     */
    protected static function createInvalidSubscriberWithMagicCall(): InvalidSubscriberWithMagicCall
    {
        return new InvalidSubscriberWithMagicCall();
    }

    /**
     * Creates the invalid subscriber with private method fixture.
     */
    protected static function createInvalidSubscriberWithPrivateMethod(): InvalidSubscriberWithPrivateMethod
    {
        return new InvalidSubscriberWithPrivateMethod();
    }

    /**
     * Creates the untyped event listener fixture.
     */
    protected static function createUntypedEventListener(): UntypedEventListener
    {
        return new UntypedEventListener();
    }

    /**
     * Creates the mixed event listener fixture.
     */
    protected static function createMixedEventListener(): MixedEventListener
    {
        return new MixedEventListener();
    }

    /**
     * Creates the object event listener fixture.
     */
    protected static function createObjectEventListener(): ObjectEventListener
    {
        return new ObjectEventListener();
    }

    /**
     * Creates the scalar event listener fixture.
     */
    protected static function createScalarEventListener(): ScalarEventListener
    {
        return new ScalarEventListener();
    }

    /**
     * Creates the scalar union event listener fixture.
     */
    protected static function createScalarUnionEventListener(): ScalarUnionEventListener
    {
        return new ScalarUnionEventListener();
    }

    /**
     * Creates the intersection event listener fixture.
     */
    protected static function createIntersectionEventListener(): IntersectionEventListener
    {
        return new IntersectionEventListener();
    }

    /**
     * Creates the dnf event listener fixture.
     */
    protected static function createDnfEventListener(): DnfEventListener
    {
        return new DnfEventListener();
    }

    /**
     * Creates a subscriber with a missing method declaration.
     *
     * @return InvalidSubscriberWithoutMethod
     */
    protected static function createSubscriberWithoutMethodDeclaration(): InvalidSubscriberWithoutMethod
    {
        return new InvalidSubscriberWithoutMethod();
    }

    /**
     * Creates a subscriber with an invalid event type.
     *
     * @return InvalidSubscriberWithEventType
     */
    protected static function createSubscriberWithInvalidEventType(): InvalidSubscriberWithEventType
    {
        return new InvalidSubscriberWithEventType();
    }

    /**
     * Creates a subscriber with an empty event type.
     *
     * @return InvalidSubscriberWithEmptyEvent
     */
    protected static function createSubscriberWithEmptyEvent(): InvalidSubscriberWithEmptyEvent
    {
        return new InvalidSubscriberWithEmptyEvent();
    }

    /**
     * Creates a subscriber with an invalid method type.
     *
     * @return InvalidSubscriberWithMethodType
     */
    protected static function createSubscriberWithInvalidMethodType(): InvalidSubscriberWithMethodType
    {
        return new InvalidSubscriberWithMethodType();
    }

    /**
     * Creates a subscriber with an empty method name.
     *
     * @return InvalidSubscriberWithEmptyMethod
     */
    protected static function createSubscriberWithEmptyMethod(): InvalidSubscriberWithEmptyMethod
    {
        return new InvalidSubscriberWithEmptyMethod();
    }

    /**
     * Creates a subscriber with an invalid priority type.
     *
     * @return InvalidSubscriberWithPriorityType
     */
    protected static function createSubscriberWithInvalidPriorityType(): InvalidSubscriberWithPriorityType
    {
        return new InvalidSubscriberWithPriorityType();
    }

    /**
     * Creates a subscriber with a null priority.
     *
     * @return InvalidSubscriberWithNullPriority
     */
    protected static function createSubscriberWithNullPriority(): InvalidSubscriberWithNullPriority
    {
        return new InvalidSubscriberWithNullPriority();
    }

    /**
     * Creates a subscriber with a non-array declaration.
     *
     * @return InvalidSubscriberWithNonArrayDeclaration
     */
    protected static function createSubscriberWithNonArrayDeclaration(): InvalidSubscriberWithNonArrayDeclaration
    {
        return new InvalidSubscriberWithNonArrayDeclaration();
    }

    /**
     * Creates a subscriber that records received events.
     */
    protected function createRecordingSubscriber(): RecordingSubscriber
    {
        return new RecordingSubscriber();
    }

    /**
     * Creates a listener that records received events.
     */
    protected function createRecordingListener(): RecordingListener
    {
        return new RecordingListener();
    }
}
