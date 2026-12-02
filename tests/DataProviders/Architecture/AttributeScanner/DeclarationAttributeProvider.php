<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\AttributeScanner;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\CustomEngineInterface;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\InternalService;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\UntaggedService;

final class DeclarationAttributeProvider
{
    /**
     * Provides PHP declarations and their expected attributes.
     *
     * @return iterable<string, array{string, array<string, list<string>>}>
     */
    public static function provide(): iterable
    {
        yield 'single attribute' => [
            'InternalService.php',
            [
                InternalService::class => [
                    Internal::class,
                ],
            ],
        ];

        yield 'no attributes' => [
            'UntaggedService.php',
            [
                UntaggedService::class => [],
            ],
        ];

        yield 'multiple attributes' => [
            'CustomEngineInterface.php',
            [
                CustomEngineInterface::class => [
                    PublicApi::class,
                    ExtensionPoint::class,
                ],
            ],
        ];

        yield 'multiple declaration types and namespaces' => [
            'MultipleDeclarations.php.txt',
            [
                'Example\First\InternalService' => [
                    Internal::class,
                ],
                'Example\First\EngineInterface' => [
                    PublicApi::class,
                    ExtensionPoint::class,
                ],
                'Example\First\InternalBehavior' => [
                    Internal::class,
                ],
                'Example\Second\Status' => [
                    PublicApi::class,
                ],
                'Example\Second\UntaggedService' => [],
            ],
        ];

        yield 'ignores anonymous classes and member attributes' => [
            'IgnoredAttributes.php.txt',
            [
                'Example\ExampleService' => [],
            ],
        ];

        yield 'empty PHP source file' => [
            '../DependencyScanner/EmptyPhpFile.php',
            [],
        ];
    }
}
