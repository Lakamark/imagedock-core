<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application\Event;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Contracts\Storage\StorageInterface;
use ImageDock\Core\Contracts\Variant\VariantGeneratorInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Original\OriginalDeletedEvent;
use ImageDock\Core\Event\Variant\VariantGeneratedEvent;
use ImageDock\Core\Event\Variant\VariantDeletedEvent;
use ImageDock\Core\Exception\Original\OriginalNotFoundException;
use ImageDock\Tests\Fixtures\Core\InMemoryStorage;
use ImageDock\Tests\Support\Application\ApplicationEventTestCase;
use Random\RandomException;
use ReflectionException;
use RuntimeException;

final class VariantEventsTest extends ApplicationEventTestCase
{
    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesEventAfterVariantIsGenerated(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $events = [];

        $provider->addListener(
            VariantGeneratedEvent::class,
            function (VariantGeneratedEvent $event) use (
                &$events,
                $app,
            ): void {
                $this->assertEquals(
                    $event->image,
                    $app->getVariant(
                        $event->originalId,
                        $event->variantName,
                    ),
                );

                $events[] = $event;
            },
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $variant = $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
        $this->assertSame('thumbnail', $events[0]->variantName);
        $this->assertSame($variant, $events[0]->image);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDoesNotDispatchGeneratedEventForExistingVariant(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantGeneratedEvent::class,
            $events,
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $generated = $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertCount(1, $events);

        $existing = $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertEquals($generated, $existing);
        $this->assertCount(1, $events);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesEventAfterVariantIsRegenerated(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantGeneratedEvent::class,
            $events,
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertCount(1, $events);

        $regenerated = $app->regenerateVariant($id, 'thumbnail');

        $this->assertCount(2, $events);
        $this->assertSame($id, $events[1]->originalId);
        $this->assertSame('thumbnail', $events[1]->variantName);
        $this->assertSame($regenerated, $events[1]->image);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDoesNotDispatchGeneratedEventWhenReadingVariant(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantGeneratedEvent::class,
            $events,
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $this->assertNull(
            $app->getVariant($id, 'thumbnail'),
        );

        $this->assertSame([], $events);

        $generated = $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertCount(1, $events);

        $existing = $app->getVariant($id, 'thumbnail');

        $this->assertEquals($generated, $existing);
        $this->assertCount(1, $events);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDoesNotDispatchGeneratedEventForMissingOriginal(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantGeneratedEvent::class,
            $events,
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        try {
            $app->getOrGenerateVariant(
                str_repeat('a', 32),
                'thumbnail',
            );

            $this->fail('Expected an original not found exception.');
        } catch (OriginalNotFoundException) {
            $this->assertSame([], $events);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDoesNotDispatchGeneratedEventWhenGeneratorFails(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantGeneratedEvent::class,
            $events,
        );

        $failure = new RuntimeException('Variant generation failure.');

        $generator = $this->createMock(VariantGeneratorInterface::class);

        $generator->expects($this->once())
            ->method('generate')
            ->willThrowException($failure);

        $app = ImageDockApplication::withStorage(
            storage: new InMemoryStorage(),
            variantGenerators: [
                'thumbnail' => $generator,
            ],
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        try {
            $app->getOrGenerateVariant($id, 'thumbnail');

            $this->fail('Expected a variant generation exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertSame([], $events);
            $this->assertNull($app->getVariant($id, 'thumbnail'));
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotDispatchGeneratedEventWhenStorageFails(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantGeneratedEvent::class,
            $events,
        );

        $failure = new RuntimeException('Variant storage failure.');
        $originalId = str_repeat('a', 32);

        $image = new StoredImage(
            $this->readImageFixture(),
            'image/png',
        );

        $generator = $this->createSuccessfulVariantGenerator($image);

        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('findOriginal')
            ->with($originalId)
            ->willReturn($image);

        $storage->expects($this->once())
            ->method('findVariant')
            ->with($originalId, 'thumbnail')
            ->willReturn(null);

        $storage->expects($this->once())
            ->method('storeVariant')
            ->with($originalId, 'thumbnail', $image)
            ->willThrowException($failure);

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            variantGenerators: [
                'thumbnail' => $generator,
            ],
            eventDispatcher: $dispatcher,
        );

        try {
            $app->getOrGenerateVariant($originalId, 'thumbnail');

            $this->fail('Expected a variant storage exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertSame([], $events);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testPreservesGeneratedVariantWhenListenerFails(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $failure = new RuntimeException('Listener failure.');

        $provider->addListener(
            VariantGeneratedEvent::class,
            static function (VariantGeneratedEvent $event) use ($failure): void {
                throw $failure;
            },
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $beforeGeneration = $app->getVariant($id, 'thumbnail');

        $this->assertNull($beforeGeneration);


        try {
            $app->getOrGenerateVariant($id, 'thumbnail');

            $this->fail('Expected a listener exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);

            $variant = $app->getVariant($id, 'thumbnail');

            $this->assertNotNull($variant);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDispatchesEventAfterVariantIsDeleted(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $events = [];

        $provider->addListener(
            VariantDeletedEvent::class,
            function (VariantDeletedEvent $event) use (
                &$events,
                $app,
            ): void {
                $this->assertNull(
                    $app->getVariant(
                        $event->originalId,
                        $event->variantName,
                    ),
                );

                $events[] = $event;
            },
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertNotNull($app->getVariant($id, 'thumbnail'));

        $this->assertTrue($app->deleteVariant($id, 'thumbnail'));

        $this->assertCount(1, $events);
        $this->assertSame($id, $events[0]->originalId);
        $this->assertSame('thumbnail', $events[0]->variantName);

        $this->assertNotNull($app->getOriginal($id));
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDoesNotDispatchDeletedEventForMissingVariant(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantDeletedEvent::class,
            $events,
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $this->assertFalse(
            $app->deleteVariant($id, 'thumbnail'),
        );

        $this->assertSame([], $events);
        $this->assertNotNull($app->getOriginal($id));
    }

    /**
     * @throws ReflectionException
     */
    public function testDoesNotDispatchDeletedEventWhenStorageFails(): void
    {
        $events = [];

        $dispatcher = $this->createRecordingDispatcher(
            VariantDeletedEvent::class,
            $events,
        );

        $failure = new RuntimeException('Variant deletion failure.');
        $originalId = str_repeat('a', 32);

        $storage = $this->createMock(StorageInterface::class);

        $storage->expects($this->once())
            ->method('deleteVariant')
            ->with($originalId, 'thumbnail')
            ->willThrowException($failure);

        $app = ImageDockApplication::withStorage(
            storage: $storage,
            eventDispatcher: $dispatcher,
        );

        try {
            $app->deleteVariant($originalId, 'thumbnail');

            $this->fail('Expected a variant deletion exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertSame([], $events);
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testPreservesVariantDeletionWhenListenerFails(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $failure = new RuntimeException('Listener failure.');

        $provider->addListener(
            VariantDeletedEvent::class,
            static function (VariantDeletedEvent $event) use ($failure): void {
                throw $failure;
            },
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertNotNull($app->getVariant($id, 'thumbnail'));

        try {
            $app->deleteVariant($id, 'thumbnail');

            $this->fail('Expected a listener exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame($failure, $exception);
            $this->assertNull($app->getVariant($id, 'thumbnail'));
            $this->assertNotNull($app->getOriginal($id));
        }
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function testDoesNotDispatchVariantDeletedEventDuringCascadeDeletion(): void
    {
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $originalEvents = [];
        $variantEvents = [];

        $provider->addListener(
            OriginalDeletedEvent::class,
            static function (OriginalDeletedEvent $event) use (
                &$originalEvents,
            ): void {
                $originalEvents[] = $event;
            },
        );

        $provider->addListener(
            VariantDeletedEvent::class,
            static function (VariantDeletedEvent $event) use (
                &$variantEvents,
            ): void {
                $variantEvents[] = $event;
            },
        );

        $app = $this->createApplicationWithThumbnail(
            config: $this->createApplicationConfig(),
            eventDispatcher: $dispatcher,
        );

        $id = $app->storeOriginal($this->readImageFixture());

        $app->getOrGenerateVariant($id, 'thumbnail');

        $this->assertNotNull($app->getVariant($id, 'thumbnail'));

        $this->assertTrue($app->deleteOriginal($id));

        $this->assertNull($app->getOriginal($id));
        $this->assertNull($app->getVariant($id, 'thumbnail'));

        $this->assertCount(1, $originalEvents);
        $this->assertSame($id, $originalEvents[0]->originalId);
        $this->assertSame([], $variantEvents);
    }
}
