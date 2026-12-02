<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tests\DataProviders\Architecture\Validation\ExternalDependencyValidatorProvider;
use ImageDock\Tools\Architecture\Dependency\DependencyScanResult;
use ImageDock\Tools\Architecture\Discovery\PhpDependencyScanner;
use ImageDock\Tools\Architecture\Symbol\PhpSymbol;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;
use ImageDock\Tools\Architecture\Validation\ExternalDependencyRuleInterface;
use ImageDock\Tools\Architecture\Validation\ExternalDependencyValidator;
use ImageDock\Tools\Architecture\Validation\Rules\ExternalDependencyBoundaryRule;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class ExternalDependencyValidatorTest extends TestCase
{
    private const string FIXTURE_DIRECTORY =
        __DIR__ . '/../../Fixtures/Architecture/ExternalDependencyValidator';

    /**
     * @param list<string> $files
     * @param list<string> $expectedSymbols
     */
    #[DataProviderExternal(
        ExternalDependencyValidatorProvider::class,
        'provide',
    )]
    public function testValidatesExternalSourceFiles(
        array $files,
        array $expectedSymbols,
    ): void {
        $validator = new ExternalDependencyValidator(
            new PhpDependencyScanner(),
            new ExternalDependencyBoundaryRule(),
        );

        $paths = [];

        foreach ($files as $file) {
            $paths[] = self::FIXTURE_DIRECTORY . '/' . $file;
        }

        $result = $validator->validate(
            $this->createIndex(),
            $paths,
        );

        $this->assertSame(
            $expectedSymbols === [],
            $result->isValid(),
        );

        $violations = $result->getViolations();

        $this->assertCount(
            count($expectedSymbols),
            $violations,
        );

        $actualSymbols = [];

        foreach ($violations as $violation) {
            $this->assertSame(
                'boundary.external_dependency',
                $violation->getRule(),
            );

            $this->assertSame(
                self::FIXTURE_DIRECTORY . '/InternalConsumer',
                $violation->getPath(),
            );

            $actualSymbols[] = $violation->getSymbol();
        }

        $this->assertEqualsCanonicalizing(
            $expectedSymbols,
            $actualSymbols,
        );
    }

    public function testAggregatesViolationsFromMultipleRules(): void
    {
        $path = self::FIXTURE_DIRECTORY . '/InternalConsumer';

        $violation = new ArchitectureViolation(
            rule: 'example.custom_rule',
            symbol: 'Example\InternalService',
            path: $path,
            message: 'Custom rule violation.',
        );

        $rule = $this->createMock(
            ExternalDependencyRuleInterface::class,
        );

        $rule->expects($this->once())
            ->method('validate')
            ->with(
                $this->isInstanceOf(PhpSymbolIndex::class),
                $this->isInstanceOf(DependencyScanResult::class),
                $path,
            )
            ->willReturn([$violation]);

        $validator = new ExternalDependencyValidator(
            new PhpDependencyScanner(),
            new ExternalDependencyBoundaryRule(),
            $rule,
        );

        $result = $validator->validate(
            $this->createIndex(),
            [$path],
        );

        $this->assertFalse($result->isValid());
        $this->assertCount(3, $result->getViolations());

        $this->assertSame(
            $violation,
            $result->getViolations()[2],
        );
    }

    public function testAcceptsAnEmptyRuleSet(): void
    {
        $validator = new ExternalDependencyValidator(
            new PhpDependencyScanner(),
        );

        $result = $validator->validate(
            $this->createIndex(),
            [self::FIXTURE_DIRECTORY . '/InternalConsumer'],
        );

        $this->assertTrue($result->isValid());
        $this->assertSame([], $result->getViolations());
    }

    public function testPropagatesSourceFileReadFailure(): void
    {
        $validator = new ExternalDependencyValidator(
            new PhpDependencyScanner(),
            new ExternalDependencyBoundaryRule(),
        );

        $this->expectException(SourceFileReadException::class);

        $validator->validate(
            $this->createIndex(),
            [self::FIXTURE_DIRECTORY . '/missing.php'],
        );
    }

    /**
     * Creates the Core symbol index used by the validator tests.
     */
    private function createIndex(): PhpSymbolIndex
    {
        $index = new PhpSymbolIndex();

        $symbols = [
            'Example\PublicService' => [PublicApi::class],
            'Example\InternalService' => [Internal::class],
            'Example\InternalStorage' => [Internal::class],
            'Example\ExtensionInterface' => [
                PublicApi::class,
                ExtensionPoint::class,
            ],
        ];

        foreach ($symbols as $name => $attributes) {
            $index->add(new PhpSymbol(
                name: $name,
                path: 'core/src/' . str_replace('\\', '/', $name) . '.php',
                attributes: $attributes,
            ));
        }

        return $index;
    }
}
