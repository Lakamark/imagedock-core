<?php

declare(strict_types=1);

namespace ImageDock\Core\Event;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Event\Attributes\AsImageDockListener;
use ImageDock\Core\Event\Attributes\AsImageDockSubscriber;
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use ReflectionClass;
use ReflectionAttribute;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/**
 * Resolves event types from listener declarations.
 *
 * @internal
 */
#[Internal]
final class ListenerResolver
{
    /**
     * Resolves registrations from an attributed listener.
     *
     * @param object $listener The listener instance to resolve.
     * @return list<array{
     *     eventClasses: list<class-string>,
     *     listener: callable,
     *     priority: int
     * }>
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    public function resolve(object $listener): array
    {
        $reflection = new ReflectionClass($listener);

        /** @var list<ReflectionAttribute<AsImageDockListener>> $listenerAttributes */
        $listenerAttributes = $reflection->getAttributes(
            AsImageDockListener::class,
        );

        /** @var list<ReflectionAttribute<AsImageDockSubscriber>> $subscriberAttributes */
        $subscriberAttributes = $reflection->getAttributes(
            AsImageDockSubscriber::class,
        );

        if ($listenerAttributes !== [] && $subscriberAttributes !== []) {
            throw new EventInvalidArgumentException(
                'A class cannot declare both ImageDock listener and subscriber attributes.',
            );
        }

        if ($listenerAttributes !== []) {
            return $this->resolveListener(
                $listener,
                $listenerAttributes[0]->newInstance(),
            );
        }

        if ($subscriberAttributes !== []) {
            return $this->resolveSubscriber(
                $listener,
                $subscriberAttributes[0]->newInstance(),
            );
        }

        throw new EventInvalidArgumentException(
            'The listener must declare an ImageDock listener attribute.',
        );
    }

    /**
     * Resolves the event types accepted by an invokable listener.
     *
     * @param object $listener The listener to inspect.
     * @return list<class-string> The resolved event types.
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     * @phpstan-assert callable $listener
     */
    public function resolveEventTypes(object $listener): array
    {
        if (!is_callable($listener)) {
            throw new EventInvalidArgumentException(
                'The listener must be invokable.',
            );
        }

        $inspector = new ListenerSignatureInspector();
        $reflection = $inspector->inspect($listener);

        return $this->resolveTypes(
            $reflection->getParameters()[0]->getType(),
            $reflection->getClosureScopeClass(),
            $inspector,
        );
    }

    /**
     * Resolves event types from a listener parameter type.
     *
     * @param ReflectionType|null $type The declared parameter type.
     * @param ReflectionClass<object>|null $scope The declaration scope.
     * @param ListenerSignatureInspector $inspector The signature inspector.
     * @return list<class-string> The resolved event types.
     * @throws EventInvalidArgumentException
     */
    private function resolveTypes(
        ?ReflectionType $type,
        ?ReflectionClass $scope,
        ListenerSignatureInspector $inspector,
    ): array {
        if ($type instanceof ReflectionUnionType) {
            $eventTypes = [];

            foreach ($type->getTypes() as $memberType) {
                array_push(
                    $eventTypes,
                    ...$this->resolveTypes($memberType, $scope, $inspector),
                );
            }

            return $eventTypes;
        }

        if ($type instanceof ReflectionNamedType) {
            $eventClass = $inspector->resolveTypeName($type, $scope);

            if (
                $eventClass !== null
                && (class_exists($eventClass) || interface_exists($eventClass))
            ) {
                return [$eventClass];
            }
        }

        throw new EventInvalidArgumentException(
            'Unable to resolve the listener event type.',
        );
    }

    /**
     * Resolves registrations from an attributed listener.
     *
     * @param object $listener The listener instance.
     * @param AsImageDockListener $attribute The listener declaration.
     * @return list<array{
     *     eventClasses: list<class-string>,
     *     listener: callable,
     *     priority: int
     * }>
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    private function resolveListener(
        object $listener,
        AsImageDockListener $attribute,
    ): array {
        $eventClasses = $this->resolveEventTypes($listener);

        return [
            [
                'eventClasses' => $eventClasses,
                'listener' => $listener,
                'priority' => $attribute->priority,
            ],
        ];
    }

    /**
     * Resolves registrations from an attributed subscriber.
     *
     * @param object $subscriber The subscriber instance.
     * @param AsImageDockSubscriber $attribute The subscriber declaration.
     * @return list<array{
     *     eventClasses: list<class-string>,
     *     listener: callable,
     *     priority: int
     * }>
     * @throws EventInvalidArgumentException
     */
    private function resolveSubscriber(
        object $subscriber,
        AsImageDockSubscriber $attribute,
    ): array {
        if ($attribute->events === []) {
            throw new EventInvalidArgumentException(
                'A subscriber must declare at least one event.',
            );
        }

        $registrations = [];

        foreach ($attribute->events as $declaration) {
            $this->validateSubscriberDeclaration($declaration);

            $registrations[] = [
                'eventClasses' => [$declaration['event']],
                'listener' => $this->resolveSubscriberMethod(
                    $subscriber,
                    $declaration['method'],
                ),
                'priority' => $declaration['priority'] ?? 0,
            ];
        }

        return $registrations;
    }

    /**
     * Resolves a public subscriber method as a callable.
     *
     * @param object $subscriber The subscriber instance.
     * @param string $method The declared method name.
     * @return callable The resolved listener.
     * @throws EventInvalidArgumentException
     */
    private function resolveSubscriberMethod(
        object $subscriber,
        string $method,
    ): callable {
        $listener = [$subscriber, $method];

        try {
            $reflection = new ReflectionMethod($subscriber, $method);
        } catch (ReflectionException $exception) {
            throw new EventInvalidArgumentException(
                sprintf('Subscriber method "%s" must be callable.', $method),
                previous: $exception,
            );
        }

        if (!$reflection->isPublic() || !is_callable($listener)) {
            throw new EventInvalidArgumentException(
                sprintf('Subscriber method "%s" must be callable.', $method),
            );
        }

        return $listener;
    }

    private function validateSubscriberDeclaration(mixed $declaration): void
    {
        if (!is_array($declaration)) {
            throw new EventInvalidArgumentException(
                'Subscriber declaration must be an array.',
            );
        }

        if (!isset($declaration['event'])) {
            throw new EventInvalidArgumentException(
                'Subscriber declaration must contain an event type.',
            );
        }

        if (!is_string($declaration['event']) || $declaration['event'] === '') {
            throw new EventInvalidArgumentException(
                'Subscriber event type must be a non-empty string.',
            );
        }

        if (!isset($declaration['method'])) {
            throw new EventInvalidArgumentException(
                'Subscriber declaration must contain a method name.',
            );
        }

        if (!is_string($declaration['method']) || $declaration['method'] === '') {
            throw new EventInvalidArgumentException(
                'Subscriber method name must be a non-empty string.',
            );
        }

        if (array_key_exists('priority', $declaration) && !is_int($declaration['priority'])) {
            throw new EventInvalidArgumentException(
                'Subscriber priority must be an integer.',
            );
        }
    }
}
