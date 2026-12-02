<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\Validation;

final class ExternalArchitectureEntryPointProvider
{
    /**
     * @return iterable<string, array{
     *     list<string>,
     *     int,
     *     list<string>
     * }>
     */
    public static function provide(): iterable
    {
        yield 'missing arguments' => [
            [],
            2,
            [
                'Usage:',
            ],
        ];

        yield 'missing source path' => [
            ['missing.php'],
            2,
            [
                '[ERROR]',
                'Could not resolve source path',
            ],
        ];

        yield 'public dependencies' => [
            ['PublicConsumer.php.txt'],
            0,
            [
                'External files: 1',
                'Violations: 0',
                'External architecture validation passed.',
            ],
        ];

        yield 'internal dependency' => [
            ['InternalConsumer'],
            1,
            [
                'External files: 1',
                'Violations: 1',
                'boundary.external_dependency',
                'ImageDock\Core\ImageDockCore',
                'External architecture validation failed.',
            ],
        ];

        yield 'duplicate source paths' => [
            [
                'PublicConsumer.php.txt',
                'PublicConsumer.php.txt',
            ],
            0,
            [
                'External files: 1',
                'Violations: 0',
            ],
        ];

        yield 'multiple source files' => [
            [
                'PublicConsumer.php.txt',
                'InternalConsumer',
            ],
            1,
            [
                'External files: 2',
                'Violations: 1',
                'boundary.external_dependency',
            ],
        ];

        yield 'directory without discoverable PHP files' => [
            ['.'],
            2,
            [
                'No external source files were found.',
            ],
        ];
    }
}
