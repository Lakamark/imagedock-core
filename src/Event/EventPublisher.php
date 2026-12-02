<?php

declare(strict_types=1);

namespace ImageDock\Core\Event;

use ImageDock\Core\Attributes\Internal;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Publishes lifecycle events through a shared event dispatcher.
 *
 * This component isolates internal operation components from
 * the underlying PSR-14 event dispatching contract.
 *
 * Event publication is delegated directly to the configured
 * dispatcher without modifying the event or its propagation behavior.
 *
 * The dispatcher return value is intentionally ignored.
 *
 * Exceptions thrown during dispatch are propagated without
 * interception or automatic recovery.
 *
 * This component does not manage storage transactions,
 * operation rollback, or listener registration.
 *
 * @internal
 */
#[Internal]
final readonly class EventPublisher
{
    /**
     * Initialize the event publisher with a PSR-14 dispatcher.
     *
     * The supplied dispatcher is reused for all event publications
     * performed through this publisher.
     *
     * @param EventDispatcherInterface $dispatcher The underlying
     *     dispatcher responsible for notifying event listeners.
     */
    public function __construct(
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    /**
     * Publish a lifecycle event synchronously.
     *
     * The event is passed directly to the configured dispatcher.
     * Listener resolution, execution order, and propagation control
     * are handled by the dispatcher and its listener provider.
     *
     * The dispatcher return value is ignored.
     *
     * Exceptions thrown during dispatch are propagated to the caller.
     * No retry, exception suppression, or rollback is performed.
     *
     * @param object $event The event instance to publish.
     *
     * @return void
     */
    public function publish(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
