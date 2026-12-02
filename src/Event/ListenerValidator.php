<?php

declare(strict_types=1);

namespace ImageDock\Core\Event;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/**
 * Validates listener compatibility with registered event types.
 *
 * @internal
 */
#[Internal]
final class ListenerValidator
{
    /**
     * Validates the listener signature against the event type.
     *
     * @param class-string $eventClass The registered event type.
     * @param callable $listener The listener to validate.
     *
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    public function validate(
        string $eventClass,
        callable $listener,
    ): void {
        $inspector = new ListenerSignatureInspector();
        $reflection = $inspector->inspect($listener);

        $parameter = $reflection->getParameters()[0];
        $type = $parameter->getType();
        $scope = $reflection->getClosureScopeClass();

        if (!$this->isTypeCompatible($eventClass, $type, $scope)) {
            throw new EventInvalidArgumentException(
                sprintf(
                    'Listener parameter type "%s" is incompatible with event type "%s".',
                    $type,
                    $eventClass,
                ),
            );
        }
    }

    /**
     * Determines whether a parameter type accepts the registered event type.
     *
     * @param class-string $eventClass The registered event type.
     * @param ReflectionType|null $type The listener parameter type.
     * @param ReflectionClass<object>|null $scope The callable declaration scope.
     *
     * @return bool Whether the parameter accepts the event type.
     */
    private function isTypeCompatible(
        string $eventClass,
        ?ReflectionType $type,
        ?ReflectionClass $scope,
    ): bool {
        if ($type === null) {
            return true;
        }

        if ($type instanceof ReflectionUnionType) {
            return array_any(
                $type->getTypes(),
                fn (ReflectionType $memberType): bool =>
                $this->isTypeCompatible($eventClass, $memberType, $scope),
            );
        }

        if ($type instanceof ReflectionIntersectionType) {
            return array_all(
                $type->getTypes(),
                fn (ReflectionType $memberType): bool =>
                $this->isTypeCompatible($eventClass, $memberType, $scope),
            );
        }

        if ($type instanceof ReflectionNamedType) {
            $inspector = new ListenerSignatureInspector();
            $typeName = $inspector->resolveTypeName($type, $scope);

            if ($typeName === null) {
                return false;
            }

            if (in_array($typeName, ['object', 'mixed'], true)) {
                return true;
            }

            return is_a($eventClass, $typeName, true);
        }

        return false;
    }
}
