<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\DependencyScanner;

/**
 * Provides dependency scanning scenarios for PHP import declarations.
 */
final class ImportDependencyProvider
{
    /**
     * Provides individual, aliased, grouped and mixed import scenarios.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'single class dependency' => [
            'SingleImport.php',
            [
                'ImageDock\Core\ImageDockCore',
            ],
            [
                'ImageDock\Core\ImageDockCore',
            ],
        ];

        yield 'multiple class dependencies' => [
            'MultipleImports.php',
            [
                'ImageDock\Core\Application\ImageDockApplication',
                'ImageDock\Core\ImageDockCore',
            ],
            [
                'ImageDock\Core\Application\ImageDockApplication',
                'ImageDock\Core\ImageDockCore',
            ],
        ];

        yield 'aliased class dependency' => [
            'AliasedImport.php',
            [
                'ImageDock\Core\ImageDockCore',
            ],
            [
                'ImageDock\Core\ImageDockCore',
            ],
        ];

        yield 'grouped class dependencies' => [
            'GroupedImports.php',
            [
                'ImageDock\Core\Application\ImageDockApplication',
                'ImageDock\Core\ImageDockCore',
            ],
            [
                'ImageDock\Core\Application\ImageDockApplication',
                'ImageDock\Core\ImageDockCore',
            ],
        ];

        yield 'excludes function and constant imports' => [
            'MixedImports.php',
            [
                'ImageDock\Core\Application\ImageDockApplication',
                'ImageDock\Core\ImageDockCore',
                'DateTimeImmutable',
            ],
            [
                'ImageDock\Core\Application\ImageDockApplication',
                'ImageDock\Core\ImageDockCore',
                'DateTimeImmutable',
            ],
        ];

        yield 'mixed grouped imports' => [
            'MixedGroupedImports.php',
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'unused class import' => [
            'UnusedImport.php.txt',
            [
                'ImageDock\Core\ImageDockCore',
            ],
            [],
        ];

        yield 'case insensitive class imports' => [
            'CaseInsensitiveImports.php.txt',
            [
                'DateTimeImmutable',
            ],
            [
                'DateTimeImmutable',
            ],
        ];
    }
}
