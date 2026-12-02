<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\DependencyScanner;

final class ClassReferenceDependencyProvider
{
    /**
     * Provides direct class reference dependency scenarios.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'fully qualified class dependency' => [
            'FullyQualifiedClass.php',
            [],
            ['ImageDock\Core\ImageDockCore'],
        ];

        yield 'fully qualified instantiation' => [
            'FullyQualifiedInstantiation.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'fully qualified static call' => [
            'FullyQualifiedStaticCall.php',
            [],
            ['ImageDock\Core\Application\ImageDockApplication'],
        ];

        yield 'fully qualified static property fetch' => [
            'FullyQualifiedStaticPropertyFetch.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'fully qualified instanceof' => [
            'FullyQualifiedInstanceOf.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];
    }
}
