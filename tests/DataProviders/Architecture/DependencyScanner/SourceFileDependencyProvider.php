<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\DependencyScanner;

final class SourceFileDependencyProvider
{
    /**
     * Provides source file dependency scanning scenarios.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'unique class dependencies' => [
            'DuplicateDependencies.php',
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
        ];

        yield 'empty PHP source file' => [
            'EmptyPhpFile.php',
            [],
            [],
        ];

        yield 'case insensitive class dependencies' => [
            'CaseInsensitiveDependencies.php.txt',
            [],
            [
                'DateTimeImmutable',
            ],
        ];
    }
}
