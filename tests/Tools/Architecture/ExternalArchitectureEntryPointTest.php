<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tests\DataProviders\Architecture\Validation\ExternalArchitectureEntryPointProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class ExternalArchitectureEntryPointTest extends TestCase
{
    private const string PROJECT_ROOT = __DIR__ . '/../../..';

    private const string FIXTURE_DIRECTORY =
        __DIR__ . '/../../Fixtures/Architecture/ExternalArchitecture';

    /**
     * Verifies the external architecture validation entry point.
     *
     * @param list<string> $arguments
     * @param list<string> $expectedMessages
     */
    #[DataProviderExternal(
        ExternalArchitectureEntryPointProvider::class,
        'provide',
    )]
    public function testValidatesExternalArchitecture(
        array $arguments,
        int $expectedExitCode,
        array $expectedMessages,
    ): void {
        $command = [
            PHP_BINARY,
            self::PROJECT_ROOT . '/tools/validate-external-architecture.php',
        ];

        foreach ($arguments as $argument) {
            $command[] = self::FIXTURE_DIRECTORY . '/' . $argument;
        }

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['redirect', 1],
        ];

        $process = proc_open(
            $command,
            // @phpstan-ignore argument.type (PHP requires an integer redirection target.)
            $descriptorSpec,
            $pipes,
        );

        $this->assertIsResource($process);

        fclose($pipes[0]);

        try {
            $output = stream_get_contents($pipes[1]);
        } finally {
            fclose($pipes[1]);

            $exitCode = proc_close($process);
        }

        $this->assertIsString($output);

        $this->assertSame(
            $expectedExitCode,
            $exitCode,
            $output,
        );

        foreach ($expectedMessages as $message) {
            $this->assertStringContainsString(
                $message,
                $output,
            );
        }
    }
}
