<?php

declare(strict_types=1);

namespace ImageDock\Core\Event;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Exception\Event\EventInvalidArgumentException;
use ReflectionClass;
use ReflectionException;
use ReflectionFunction;
use ReflectionNamedType;

/**
 * Inspects listener signatures and validates their structure.
 *
 * @internal
 */
#[Internal]
final class ListenerSignatureInspector
{
    /**
     * Reflects a listener and validates its parameter structure.
     *
     * @param callable $listener The listener to inspect.
     * @return ReflectionFunction The validated listener reflection.
     * @throws EventInvalidArgumentException
     * @throws ReflectionException
     */
    public function inspect(callable $listener): ReflectionFunction
    {
        $reflection = new ReflectionFunction($listener(...));

        if ($reflection->getNumberOfParameters() !== 1) {
            throw new EventInvalidArgumentException(
                'A listener must declare exactly one event parameter.',
            );
        }

        $parameter = $reflection->getParameters()[0];

        if ($parameter->isPassedByReference()) {
            throw new EventInvalidArgumentException(
                'The event parameter must not be passed by reference.',
            );
        }

        if ($parameter->isVariadic()) {
            throw new EventInvalidArgumentException(
                'The event parameter must not be variadic.',
            );
        }

        return $reflection;
    }

    /**
     * Resolves a named type within its declaration scope.
     *
     * @param ReflectionNamedType $type The declared type.
     * @param ReflectionClass<object>|null $scope The declaration scope.
     * @return string|null The resolved type name.
     */
    public function resolveTypeName(
        ReflectionNamedType $type,
        ?ReflectionClass $scope,
    ): ?string {
        $typeName = $type->getName();

        if ($typeName === 'self') {
            return $scope?->getName();
        }

        if ($typeName === 'parent') {
            $parentClass = $scope?->getParentClass();

            return $parentClass instanceof ReflectionClass
                ? $parentClass->getName()
                : null;
        }

        return $typeName;
    }
}
