<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\DependencyScanner;

final class StructuralDependencyProvider
{
    /**
     * Provides structural class dependency scenarios.
     *
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'fully qualified class extends' => [
            'FullyQualifiedClassExtends.php',
            [],
            [
                'RuntimeException',
            ],
        ];

        yield 'fully qualified class implements' => [
            'FullyQualifiedClassImplements.php',
            [],
            [
                'Countable',
                'Stringable',
            ],
        ];

        yield 'fully qualified interface extends' => [
            'FullyQualifiedInterfaceExtends.php',
            [],
            [
                'Countable',
                'Stringable',
            ],
        ];

        yield 'fully qualified trait use' => [
            'FullyQualifiedTraitUse.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleTrait',
            ],
        ];

        yield 'fully qualified attribute' => [
            'FullyQualifiedAttribute.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleAttribute',
            ],
        ];

        yield 'multiple attributes' => [
            'MultipleAttributes.php',
            [],
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleAttribute',
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleMarkerAttribute',
            ],
        ];

        yield 'fully qualified enum implements' => [
            'FullyQualifiedEnumImplements.php',
            [],
            [
                'Countable',
            ],
        ];
    }
}
