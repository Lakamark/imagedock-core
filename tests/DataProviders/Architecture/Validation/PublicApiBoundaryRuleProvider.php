<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\Validation;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;

final class PublicApiBoundaryRuleProvider
{
    /**
     * @return iterable<string, array{
     *     list<string>,
     *     list<string>,
     *     list<string>,
     *     int
     * }>
     */
    public static function provide(): iterable
    {
        yield 'public API exposes internal type' => [
            [PublicApi::class],
            [Internal::class],
            ['Example\Target'],
            1,
        ];

        yield 'public API exposes public type' => [
            [PublicApi::class],
            [PublicApi::class],
            ['Example\Target'],
            0,
        ];

        yield 'extension point exposes internal type' => [
            [PublicApi::class, ExtensionPoint::class],
            [Internal::class],
            ['Example\Target'],
            1,
        ];

        yield 'internal symbol exposes internal type' => [
            [Internal::class],
            [Internal::class],
            ['Example\Target'],
            0,
        ];

        yield 'internal symbol exposes public type' => [
            [Internal::class],
            [PublicApi::class],
            ['Example\Target'],
            0,
        ];

        yield 'public API exposes external type' => [
            [PublicApi::class],
            [Internal::class],
            ['Vendor\ExternalService'],
            0,
        ];

        yield 'public API references itself' => [
            [PublicApi::class],
            [Internal::class],
            ['Example\Source'],
            0,
        ];

        yield 'public API without signature references' => [
            [PublicApi::class],
            [Internal::class],
            [],
            0,
        ];

        yield 'case insensitive internal reference' => [
            [PublicApi::class],
            [Internal::class],
            ['example\target'],
            1,
        ];

        yield 'mixed public signature references' => [
            [PublicApi::class],
            [Internal::class],
            [
                'Example\Source',
                'Vendor\ExternalService',
                'Example\Target',
            ],
            1,
        ];

        yield 'unclassified source' => [
            [],
            [Internal::class],
            ['Example\Target'],
            0,
        ];

        yield 'unclassified target' => [
            [PublicApi::class],
            [],
            ['Example\Target'],
            0,
        ];
    }
}
