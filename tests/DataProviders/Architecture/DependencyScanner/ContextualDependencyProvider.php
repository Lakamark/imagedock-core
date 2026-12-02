<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\DependencyScanner;

final class ContextualDependencyProvider
{
    /**
     * Provides contextual class dependency scenarios.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'class from same namespace' => [
            'Symbols/RelativeClassReference.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'namespace alias resolution' => [
            'NamespaceAlias.php',
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols',
            ],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'ignores dynamic class references' => [
            'DynamicClassReferences.php',
            [],
            [],
        ];

        yield 'ignores contextual class references' => [
            'ContextualClassReferences.php',
            [],
            [
                'RuntimeException',
            ],
        ];

        yield 'multiple namespaces with independent aliases' => [
            'MultipleNamespaces.php.txt',
            [
                'DateTimeImmutable',
                'DateTime',
            ],
            [
                'DateTimeImmutable',
                'DateTime',
            ],
        ];
    }
}
