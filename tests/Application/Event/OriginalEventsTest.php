<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application\Event;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Original\OriginalStoredEvent;
use ImageDock\Core\Event\Original\OriginalDeletedEvent;
use ImageDock\Core\Exception\Original\InvalidOriginalImageException;
use ImageDock\Tests\Fixtures\Core\InMemoryStorage;
use ImageDock\Tests\Support\Application\ApplicationEventTestCase;
use Random\RandomException;
use ReflectionException;
use RuntimeException;

final class OriginalEventsTest extends ApplicationEventTestCase
{
    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesEventAfterOriginalIsStored(): void
    {
        $storage = new InMemoryStorage();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $events = [];

        $provider->addListener(
            OriginalStoredEvent::class,
            function (OriginalStoredEvent $event) use (&$events, $storage): void {
                $this->assertEquals(
                    $event->image,
                    $storage->findOriginal($event->originalId),
                );

                $events[] = $event;
            },
        );

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        $bytes = $this->readImageFixture();
        $id = $app->storeOriginal($bytes);

        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
        $this->assertSame($bytes, $events[0]->image->bytes);
        $this->assertSame('image/png', $events[0]->image->mediaType);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesEventOnlyOnceWhenStoringOriginalFromFile(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $events = [];

        $provider->addListener(
            OriginalStoredEvent::class,
            function (OriginalStoredEvent $event) use (&$events): void {
                $events[] = $event;
            },
        );

        $app = ImageDockApplication::withStorage(
            storage: new InMemoryStorage(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginalFromFile(
            $this->imageFixturePath(),
        );

        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testDoesNotDispatchStoredEventForInvalidOriginal(): void
    {
        $events = [];


        $dispatcher = $this->createRecordingDispatcher(
            OriginalStoredEvent::class,
            $events,
        );

        $app = ImageDockApplication::withStorage(
            storage: new InMemoryStorage(),
            eventDispatcher: $dispatcher,
        );

        try {
            $app->storeOriginal('invalid image content');

            $this->fail('Expected an invalid original image exception.');
        } catch (InvalidOriginalImageException) {
            $this->assertSame([], $events);
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testDoesNotDispatchStoredEventWhenStorageFails(): void
    {
        $events = [];


        $dispatcher = $this->createRecordingDispatcher(
            OriginalStoredEvent::class,
            $events,
        );

        $failure = new RuntimeException('Storage failure.');

        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('storeOriginal')
            ->willThrowException($failure);

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        try {
            $app->storeOriginal($this->readImageFixture());

            $this->fail('Expected a storage exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertSame([], $events);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesStoredEventWhenCreatedFromConfig(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            OriginalStoredEvent::class,
            $events,
        );

        $app = ImageDockApplication::fromConfig(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $bytes = $this->readImageFixture();
        $id = $app->storeOriginal($bytes);

        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
        $this->assertSame($bytes, $events[0]->image->bytes);
        $this->assertSame('image/png', $events[0]->image->mediaType);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testPreservesStoredOriginalWhenListenerFails(): void
    {
        $storage = new InMemoryStorage();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $failure = new RuntimeException('Listener failure.');
        $originalId = null;

        $provider->addListener(
            OriginalStoredEvent::class,
            static function (OriginalStoredEvent $event) use (
                &$originalId,
                $failure,
            ): void {
                $originalId = $event->originalId;

                throw $failure;
            },
        );

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        $bytes = $this->readImageFixture();

        try {
            $app->storeOriginal($bytes);

            $this->fail('Expected a listener exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertNotNull($originalId);

            $stored = $storage->findOriginal($originalId);

            $this->assertNotNull($stored);
            $this->assertSame($bytes, $stored->bytes);
            $this->assertSame('image/png', $stored->mediaType);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesEventAfterOriginalIsDeleted(): void
    {
        $storage = new InMemoryStorage();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $events = [];

        $provider->addListener(
            OriginalDeletedEvent::class,
            function (OriginalDeletedEvent $event) use (
                &$events,
                $storage,
            ): void {
                $this->assertNull(
                    $storage->findOriginal($event->originalId),
                );

                $events[] = $event;
            },
        );

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $this->assertTrue($app->deleteOriginal($id));
        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotDispatchDeletedEventForMissingOriginal(): void
    {
        $events = [];

        $provider = new ListenerProvider();
        $dispatcher = $this->createRecordingDispatcher(
            OriginalDeletedEvent::class,
            $events,
        );

        $provider->addListener(
            OriginalDeletedEvent::class,
            static function (OriginalDeletedEvent $event) use (&$events): void {
                $events[] = $event;
            },
        );

        $app = ImageDockApplication::withStorage(
            storage: new InMemoryStorage(),
            eventDispatcher: $dispatcher,
        );

        $this->assertFalse(
            $app->deleteOriginal(str_repeat('a', 32)),
        );

        $this->assertSame([], $events);
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotDispatchDeletedEventWhenStorageFails(): void
    {
        $events = [];

        $provider = new ListenerProvider();
        $dispatcher = $this->createRecordingDispatcher(
            OriginalDeletedEvent::class,
            $events,
        );

        $provider->addListener(
            OriginalDeletedEvent::class,
            static function (OriginalDeletedEvent $event) use (&$events): void {
                $events[] = $event;
            },
        );

        $failure = new RuntimeException('Storage deletion failure.');
        $originalId = str_repeat('a', 32);

        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('deleteOriginal')
            ->with($originalId)
            ->willThrowException($failure);

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        try {
            $app->deleteOriginal($originalId);

            $this->fail('Expected a storage deletion exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertSame([], $events);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesDeletedEventAfterCascadeDeletion(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $app = ImageDockApplication::fromConfig(
            config: $this->createApplicationConfig(),
            variantDefinitions: [
                'thumbnail' => new VariantDefinition(
                    maxWidth: 120,
                    maxHeight: 120,
                ),
            ],
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertNotNull(
            $app->getVariant($id, 'thumbnail'),
        );

        $events = [];

        $provider->addListener(
            OriginalDeletedEvent::class,
            function (OriginalDeletedEvent $event) use (&$events, $app): void {
                $this->assertNull(
                    $app->getOriginal($event->originalId),
                );

                $this->assertNull(
                    $app->getVariant($event->originalId, 'thumbnail'),
                );

                $events[] = $event;
            },
        );

        $this->assertTrue($app->deleteOriginal($id));
        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testPreservesOriginalDeletionWhenListenerFails(): void
    {
        $storage = new InMemoryStorage();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $failure = new RuntimeException('Listener failure.');

        $provider->addListener(
            OriginalDeletedEvent::class,
            static function (OriginalDeletedEvent $event) use ($failure): void {
                throw $failure;
            },
        );

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $this->assertNotNull($storage->findOriginal($id));

        try {
            $app->deleteOriginal($id);

            $this->fail('Expected a listener exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertNull($storage->findOriginal($id));
        }
    }
}
