<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\DependencyScanner;

final class TypeDependencyProvider
{
    /**
     * Provides type declaration dependency scenarios.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'fully qualified return type' => [
            'FullyQualifiedReturnType.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'fully qualified parameter type' => [
            'FullyQualifiedParameterType.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'fully qualified property type' => [
            'FullyQualifiedPropertyType.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'fully qualified union type' => [
            'FullyQualifiedUnionType.php',
            [],
            [
                'DateTimeImmutable',
                'DateTime',
            ],
        ];

        yield 'fully qualified intersection type' => [
            'FullyQualifiedIntersectionType.php',
            [],
            [
                'Countable',
                'Iterator',
            ],
        ];

        yield 'fully qualified DNF type' => [
            'FullyQualifiedDnfType.php',
            [],
            [
                'Countable',
                'Iterator',
                'ArrayObject',
            ],
        ];

        yield 'fully qualified catch types' => [
            'FullyQualifiedCatchType.php',
            [],
            [
                'RuntimeException',
                'LogicException',
            ],
        ];

        yield 'fully qualified function return type' => [
            'FullyQualifiedFunctionReturnType.php',
            [],
            [
                'DateTimeImmutable',
                'RuntimeException',
            ],
        ];

        yield 'fully qualified closure return type' => [
            'FullyQualifiedClosureReturnType.php',
            [],
            [
                'DateTimeImmutable',
                'RuntimeException',
            ],
        ];

        yield 'fully qualified arrow function return type' => [
            'FullyQualifiedArrowFunctionReturnType.php',
            [],
            [
                'DateTimeImmutable',
                'RuntimeException',
            ],
        ];

        yield 'fully qualified class constant type' => [
            'FullyQualifiedClassConstantType.php',
            [],
            [
                'DateTimeImmutable',
            ],
        ];

        yield 'excludes native types' => [
            'NativeTypes.php',
            [],
            [],
        ];
    }
}
