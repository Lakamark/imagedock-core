# Event Propagation

Event propagation describes how an event is passed from one listener to another during dispatching.

ImageDock follows the propagation rules defined by
the [PSR-14 Event Dispatcher standard](https://www.php-fig.org/psr/psr-14/).

## Default propagation behavior

By default, an event is passed to every matching listener in the order supplied by the listener provider.

Each listener receives the same event instance.

Propagation continues until:

- All matching listeners have been executed.
- A stoppable event reports that its propagation has been stopped.
- A listener throws an exception or an error.

## Stoppable events

An event can implement `Psr\EventDispatcher\StoppableEventInterface` to support stopping its propagation.

The interface defines the following method:

```php
public function isPropagationStopped(): bool;
```

ImageDock does not require a specific base class or provide a mandatory implementation for stoppable events.

Consumers are responsible for defining how their events stop propagation.

## Creating a stoppable event

The following example demonstrates a custom stoppable event.

```php
use Psr\EventDispatcher\StoppableEventInterface;

final class ImageProcessingEvent implements StoppableEventInterface
{
    private bool $propagationStopped = false;

    public function stopPropagation(): void
    {
        $this->propagationStopped = true;
    }

    public function isPropagationStopped(): bool
    {
        return $this->propagationStopped;
    }
}
```

The `stopPropagation()` method belongs to the custom event implementation. It is not required by
`StoppableEventInterface`.

The dispatcher only relies on the `isPropagationStopped()` method.

## Stopping propagation from a listener

A listener can stop propagation by modifying the state of a stoppable event.

```php
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;

$provider = new ListenerProvider();
$dispatcher = new EventDispatcher($provider);

$provider->addListener(
    ImageProcessingEvent::class,
    function (ImageProcessingEvent $event): void {
        echo 'First listener';

        $event->stopPropagation();
    },
    100,
);

$provider->addListener(
    ImageProcessingEvent::class,
    function (ImageProcessingEvent $event): void {
        echo 'Second listener';
    },
);

$dispatcher->dispatch(new ImageProcessingEvent());
```

The output is:

```text
First listener
```

The second listener is not executed because the first listener stopped event propagation.

## Propagation lifecycle

Before invoking each matching listener, the dispatcher checks whether the event implements `StoppableEventInterface`.

If the event implements the interface and `isPropagationStopped()` returns `true`, the dispatcher stops invoking
listeners.

```mermaid
flowchart TD
    A[Dispatch event] --> B[Get matching listeners]
    B --> C{Next listener available?}
    C -->|No| G[Return original event]
    C -->|Yes| D{Propagation stopped?}
    D -->|Yes| G
    D -->|No| E[Invoke listener]
    E -->|Success| C
    E -->|Exception or error| F[Propagate failure]
```

When dispatching completes without an exception or an error, the dispatcher returns the original event instance,
including when propagation has been stopped.

## Previously stopped events

An event may already have its propagation stopped before being dispatched.

```php
$event = new ImageProcessingEvent();

$event->stopPropagation();

$result = $dispatcher->dispatch($event);
```

No listeners are invoked.

The returned object remains the original event instance.

```php
$result === $event; // true
```

Stopping propagation prevents listener invocation. It does not necessarily prevent the dispatcher from requesting
matching listeners from the listener provider.

## Listener return values

Listener return values do not control event propagation.

For example:

```php
$provider->addListener(
    ImageProcessingEvent::class,
    function (ImageProcessingEvent $event): bool {
        return false;
    },
);
```

Returning `false` does not stop propagation.

The dispatcher ignores all listener return values.

Propagation can be stopped through the state of an event implementing `StoppableEventInterface`.

## Propagation across registration methods

Propagation rules apply consistently to all listener registration methods:

- Manually registered listeners.
- Listeners declared with `AsImageDockListener`.
- Subscribers declared with `AsImageDockSubscriber`.

A manually registered listener can prevent a subscriber method from being executed.

Similarly, a subscriber method can prevent an attributed listener from being executed.

The registration method does not affect propagation behavior.

## Exceptions and errors

If a listener throws an exception or an error, event dispatching is interrupted immediately.

Subsequent listeners are not invoked.

The original exception or error is propagated to the caller.

```php
$provider->addListener(
    ImageProcessingEvent::class,
    function (ImageProcessingEvent $event): void {
        throw new RuntimeException('Event processing failed.');
    },
    100,
);

try {
    $dispatcher->dispatch(new ImageProcessingEvent());
} catch (RuntimeException $exception) {
    // Handle the original exception.
}
```

The dispatcher does not suppress, wrap, or replace the exception.

An exception interrupts dispatching independently of whether the event implements `StoppableEventInterface`.

## Stopped propagation and exceptions

Stopping propagation and throwing an exception are distinct behaviors.

| Behavior                    | Stops subsequent listeners | Returns the original event | Propagates an exception |
|-----------------------------|----------------------------|----------------------------|-------------------------|
| Normal completion           | No                         | Yes                        | No                      |
| Stopped propagation         | Yes                        | Yes                        | No                      |
| Listener exception or error | Yes                        | No                         | Yes                     |

Stopping propagation is a normal completion condition.

Throwing an exception or an error interrupts dispatching and transfers control to the caller.

## Propagation and operation cancellation

Stopping event propagation does not automatically cancel an ImageDock operation.

Event propagation controls which listeners are invoked during a specific dispatch.

It does not automatically:

- Cancel image generation.
- Prevent an image from being stored.
- Prevent an image from being deleted.
- Restore previously modified files.
- Roll back storage operations.
- Release application-managed resources.

Operation cancellation must be explicitly defined and handled by the component responsible for the operation.

Consumers must not assume that stopping an event also cancels the operation that dispatched it.

## Listener side effects

The event dispatcher does not provide transactional execution.

Changes made by previously executed listeners are not automatically reverted when:

- Event propagation is stopped.
- A subsequent listener throws an exception.
- A subsequent listener throws an error.

Consumers are responsible for managing listener side effects and implementing compensation or transaction mechanisms
when required.

## Nested event dispatching

A listener may dispatch another event using an event dispatcher.

Because dispatching is synchronous, the nested dispatch executes before control returns to the original listener.

Each dispatch evaluates propagation using the event instance it receives.

The dispatcher does not provide automatic recursion detection or protection against circular event dispatching.

Consumers should avoid dispatching events recursively without an explicit termination condition.

## Architectural responsibilities

The event dispatcher is responsible for:

- Respecting stoppable event state.
- Checking propagation before invoking each listener.
- Interrupting execution when propagation is stopped.
- Propagating listener exceptions and errors.

The event object is responsible for exposing its propagation state.

The component dispatching the event is responsible for interpreting its outcome within the application or operation
lifecycle.

## Further reading

- [Event system overview](overview.md)
- [Event dispatcher](dispatcher.md)
- [Event listeners](listeners.md)
- [Event subscribers](subscribers.md)
- [Listener priorities](priorities.md)
