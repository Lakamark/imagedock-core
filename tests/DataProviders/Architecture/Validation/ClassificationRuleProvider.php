<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\Validation;

use Attribute;
use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;

final class ClassificationRuleProvider
{
    /**
     * Provides architectural attribute combinations and expected violations.
     *
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function provide(): iterable
    {
        yield 'missing classification' => [
            [],
            ['classification.required'],
        ];

        yield 'internal symbol' => [
            [Internal::class],
            [],
        ];

        yield 'public symbol' => [
            [PublicApi::class],
            [],
        ];

        yield 'unclassified extension point' => [
            [ExtensionPoint::class],
            [
                'classification.required',
                'classification.extension_visibility',
            ],
        ];

        yield 'public extension point' => [
            [PublicApi::class, ExtensionPoint::class],
            [],
        ];

        yield 'conflicting classification' => [
            [Internal::class, PublicApi::class],
            ['classification.conflict'],
        ];

        yield 'internal extension point' => [
            [Internal::class, ExtensionPoint::class],
            ['classification.extension_visibility'],
        ];

        yield 'all architectural attributes' => [
            [Internal::class, PublicApi::class, ExtensionPoint::class],
            ['classification.conflict'],
        ];

        yield 'unrelated attribute' => [
            [Attribute::class],
            ['classification.required'],
        ];

        yield 'unrelated attribute with public classification' => [
            [Attribute::class, PublicApi::class],
            [],
        ];

        yield 'case-insensitive public extension point' => [
            [
                strtolower(PublicApi::class),
                strtoupper(ExtensionPoint::class),
            ],
            [],
        ];

        yield 'case-insensitive conflicting classification' => [
            [
                strtolower(Internal::class),
                strtoupper(PublicApi::class),
            ],
            ['classification.conflict'],
        ];
    }
}
