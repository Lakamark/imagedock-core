<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\Validation;

final class ExternalDependencyBoundaryRuleProvider
{
    /**
     * @return iterable<string, array{
     *     list<string>,
     *     list<string>,
     *     list<string>
     * }>
     */
    public static function provide(): iterable
    {
        yield 'public import' => [
            ['Example\PublicService'],
            [],
            [],
        ];

        yield 'internal import' => [
            ['Example\InternalService'],
            [],
            ['Example\InternalService'],
        ];

        yield 'direct internal reference' => [
            [],
            ['Example\InternalService'],
            ['Example\InternalService'],
        ];

        yield 'duplicate import and reference' => [
            ['Example\InternalService'],
            ['Example\InternalService'],
            ['Example\InternalService'],
        ];

        yield 'extension point reference' => [
            ['Example\ExtensionInterface'],
            ['Example\ExtensionInterface'],
            [],
        ];

        yield 'third-party dependency' => [
            ['Vendor\ExternalService'],
            ['Vendor\ExternalService'],
            [],
        ];

        yield 'case insensitive internal reference' => [
            ['example\internalservice'],
            ['EXAMPLE\INTERNALSERVICE'],
            ['Example\InternalService'],
        ];

        yield 'multiple internal dependencies' => [
            ['Example\InternalService'],
            ['Example\InternalStorage'],
            [
                'Example\InternalService',
                'Example\InternalStorage',
            ],
        ];

        yield 'no dependencies' => [
            [],
            [],
            [],
        ];

        yield 'mixed dependencies' => [
            [
                'Example\PublicService',
                'Example\InternalService',
                'Vendor\ExternalService',
            ],
            [
                'Example\ExtensionInterface',
                'Example\InternalStorage',
            ],
            [
                'Example\InternalService',
                'Example\InternalStorage',
            ],
        ];

        yield 'repeated internal references' => [
            [],
            [
                'Example\InternalService',
                'Example\InternalService',
            ],
            ['Example\InternalService'],
        ];

        yield 'unclassified dependency' => [
            ['Example\UnclassifiedService'],
            ['Example\UnclassifiedService'],
            [],
        ];
    }
}
