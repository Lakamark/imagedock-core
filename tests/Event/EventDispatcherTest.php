<?php

declare(strict_types=1);

namespace ImageDock\Tests\Event;

use ImageDock\Tests\Support\Event\EventTestCase;
use ImageDock\Tests\Support\Event\StoppableEvent;
use RuntimeException;
use stdClass;

final class EventDispatcherTest extends EventTestCase
{
    public function testDispatchCallsListenerAndReturnsEvent(): void
    {
        $event = new stdClass();
        $receivedEvent = null;

        $listener = static function (object $event) use (&$receivedEvent): void {
            $receivedEvent = $event;
        };

        $dispatcher = $this->createDispatcher($event, [$listener]);

        $result = $dispatcher->dispatch($event);

        $this->assertSame($event, $receivedEvent);
        $this->assertSame($event, $result);
    }

    public function testDispatchCallsListenersInProvidedOrder(): void
    {
        $event = new stdClass();
        $executionOrder = [];

        $listeners = [
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'first';
            },
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'second';
            },
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'third';
            },
        ];

        $dispatcher = $this->createDispatcher($event, $listeners);

        $dispatcher->dispatch($event);

        $this->assertSame(
            ['first', 'second', 'third'],
            $executionOrder,
        );
    }

    public function testDispatchReturnsEventWhenNoListenersAreRegistered(): void
    {
        $event = new stdClass();

        $dispatcher = $this->createDispatcher($event);

        $result = $dispatcher->dispatch($event);

        $this->assertSame($event, $result);
    }

    public function testDispatchPropagatesListenerExceptionAndStopsExecution(): void
    {
        $event = new stdClass();
        $exception = new RuntimeException('Listener failed.');
        $executionOrder = [];

        $listeners = [
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'first';
            },
            static function (object $event) use ($exception): void {
                throw $exception;
            },
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'third';
            },
        ];

        $dispatcher = $this->createDispatcher($event, $listeners);

        try {
            $dispatcher->dispatch($event);

            $this->fail('Expected listener exception was not thrown.');
        } catch (RuntimeException $caughtException) {
            $this->assertSame($exception, $caughtException);
            $this->assertSame(['first'], $executionOrder);
        }
    }

    public function testDispatchStopsWhenEventPropagationIsStopped(): void
    {
        $event = new StoppableEvent();
        $executionOrder = [];

        $listeners = [
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'first';
            },
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'second';

                if ($event instanceof StoppableEvent) {
                    $event->stopPropagation();
                }
            },
            static function (object $event) use (&$executionOrder): void {
                $executionOrder[] = 'third';
            },
        ];

        $dispatcher = $this->createDispatcher($event, $listeners);

        $result = $dispatcher->dispatch($event);

        $this->assertSame($event, $result);
        $this->assertTrue($event->isPropagationStopped());
        $this->assertSame(['first', 'second'], $executionOrder);
    }

    public function testDispatchDoesNotCallListenersWhenEventIsAlreadyStopped(): void
    {
        $event = new StoppableEvent();
        $event->stopPropagation();

        $listener = function (object $event): void {
            $this->fail('Listener must not be called.');
        };

        $dispatcher = $this->createDispatcher($event, [$listener]);

        $result = $dispatcher->dispatch($event);

        $this->assertSame($event, $result);
        $this->assertTrue($event->isPropagationStopped());
    }

    public function testIgnoresListenerReturnValues(): void
    {
        $event = new stdClass();
        $calls = [];

        $firstListener = static function (object $event) use (&$calls): bool {
            $calls[] = 'first';

            return false;
        };

        $secondListener = static function (object $event) use (&$calls): void {
            $calls[] = 'second';
        };

        $dispatcher = $this->createDispatcher(
            $event,
            [$firstListener, $secondListener],
        );

        $this->assertSame($event, $dispatcher->dispatch($event));

        $this->assertSame(['first', 'second'], $calls);
    }
}
