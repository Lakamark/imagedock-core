<?php

declare(strict_types=1);

namespace ImageDock\Tests\DataProviders\Architecture\Validation;

final class ExternalDependencyValidatorProvider
{
    /**
     * @return iterable<string, array{
     *     list<string>,
     *     list<string>
     * }>
     */
    public static function provide(): iterable
    {
        yield 'public dependencies' => [
            ['PublicConsumer.php.txt'],
            [],
        ];

        yield 'internal dependencies in extensionless file' => [
            ['InternalConsumer'],
            [
                'Example\InternalService',
                'Example\InternalStorage',
            ],
        ];

        yield 'multiple source files' => [
            [
                'PublicConsumer.php.txt',
                'InternalConsumer',
            ],
            [
                'Example\InternalService',
                'Example\InternalStorage',
            ],
        ];

        yield 'no source files' => [
            [],
            [],
        ];
    }
}
