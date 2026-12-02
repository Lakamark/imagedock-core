<?php

declare(strict_types=1);

namespace ImageDock\Tests\Integration\Event;

use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Tests\Support\Event\EventTestCase;
use ImageDock\Tests\Support\Event\StoppableEvent;
use ReflectionException;
use RuntimeException;
use stdClass;

final class EventIntegrationTest extends EventTestCase
{
    /**
     * @throws ReflectionException
     */
    public function testDispatchesEventsToRegisteredSubscriber(): void
    {
        $subscriber = $this->createRecordingSubscriber();

        $provider = new ListenerProvider();
        $provider->register($subscriber);

        $dispatcher = new EventDispatcher($provider);

        $createdEvent = new stdClass();
        $stoppableEvent = new StoppableEvent();

        $this->assertSame(
            $createdEvent,
            $dispatcher->dispatch($createdEvent),
        );

        $this->assertSame(
            $stoppableEvent,
            $dispatcher->dispatch($stoppableEvent),
        );

        $this->assertSame(
            [$createdEvent, $stoppableEvent],
            $subscriber->getReceivedEvents(),
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testRespectsPrioritiesAcrossListenersAndSubscribers(): void
    {
        $subscriber = $this->createRecordingSubscriber();

        $provider = new ListenerProvider();
        $provider->register($subscriber);

        $receivedEvents = [];

        $provider->addListener(
            stdClass::class,
            function (stdClass $event) use ($subscriber, &$receivedEvents): void {
                $receivedEvents[] = $subscriber->getReceivedEvents();
            },
            200,
        );

        $provider->addListener(
            stdClass::class,
            function (stdClass $event) use ($subscriber, &$receivedEvents): void {
                $receivedEvents[] = $subscriber->getReceivedEvents();
            },
            -100,
        );

        $dispatcher = new EventDispatcher($provider);
        $event = new stdClass();

        $dispatcher->dispatch($event);

        $this->assertSame(
            [
                [],
                [$event],
            ],
            $receivedEvents,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testPreservesRegistrationOrderAcrossListenersAndSubscribers(): void
    {
        $subscriber = $this->createRecordingSubscriber();

        $provider = new ListenerProvider();
        $receivedEvents = [];

        $provider->addListener(
            stdClass::class,
            function (stdClass $event) use ($subscriber, &$receivedEvents): void {
                $receivedEvents[] = $subscriber->getReceivedEvents();
            },
            100,
        );

        $provider->register($subscriber);

        $provider->addListener(
            stdClass::class,
            function (stdClass $event) use ($subscriber, &$receivedEvents): void {
                $receivedEvents[] = $subscriber->getReceivedEvents();
            },
            100,
        );

        $dispatcher = new EventDispatcher($provider);
        $event = new stdClass();

        $dispatcher->dispatch($event);

        $this->assertSame(
            [
                [],
                [$event],
            ],
            $receivedEvents,
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testSupportsAllListenerRegistrationModes(): void
    {
        $listener = $this->createRecordingListener();
        $subscriber = $this->createRecordingSubscriber();

        $provider = new ListenerProvider();

        $receivedEvents = [];

        $provider->register($subscriber);
        $provider->register($listener);

        $provider->addListener(
            stdClass::class,
            function (stdClass $event) use (&$receivedEvents): void {
                $receivedEvents[] = $event;
            },
        );

        $dispatcher = new EventDispatcher($provider);
        $event = new stdClass();

        $dispatcher->dispatch($event);

        $this->assertSame([$event], $listener->getReceivedEvents());
        $this->assertSame([$event], $subscriber->getReceivedEvents());
        $this->assertSame([$event], $receivedEvents);
    }

    /**
     * @throws ReflectionException
     */
    public function testStopsPropagationBeforeReachingSubscriber(): void
    {
        $subscriber = $this->createRecordingSubscriber();

        $provider = new ListenerProvider();
        $provider->register($subscriber);

        $provider->addListener(
            StoppableEvent::class,
            function (StoppableEvent $event): void {
                $event->stopPropagation();
            },
            100,
        );

        $dispatcher = new EventDispatcher($provider);
        $event = new StoppableEvent();

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertTrue($event->isPropagationStopped());
        $this->assertSame([], $subscriber->getReceivedEvents());
    }

    /**
     * @throws ReflectionException
     */
    public function testPropagatesListenerExceptionAndInterruptsDispatch(): void
    {
        $subscriber = $this->createRecordingSubscriber();

        $provider = new ListenerProvider();
        $provider->register($subscriber);

        $exception = new RuntimeException('Listener execution failed.');

        $provider->addListener(
            stdClass::class,
            function (stdClass $event) use ($exception): void {
                throw $exception;
            },
            200,
        );

        $dispatcher = new EventDispatcher($provider);

        try {
            $dispatcher->dispatch(new stdClass());

            $this->fail('Expected the listener exception to propagate.');
        } catch (RuntimeException $caughtException) {
            $this->assertSame($exception, $caughtException);
            $this->assertSame([], $subscriber->getReceivedEvents());
        }
    }
}
