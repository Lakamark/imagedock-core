<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tests\DataProviders\Architecture\Validation\ExternalDependencyBoundaryRuleProvider;
use ImageDock\Tools\Architecture\Dependency\DependencyScanResult;
use ImageDock\Tools\Architecture\Symbol\PhpSymbol;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\Rules\ExternalDependencyBoundaryRule;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class ExternalDependencyBoundaryRuleTest extends TestCase
{
    /**
     * @param list<string> $imports
     * @param list<string> $references
     * @param list<string> $expectedSymbols
     */
    #[DataProviderExternal(
        ExternalDependencyBoundaryRuleProvider::class,
        'provide',
    )]
    public function testValidatesExternalDependencies(
        array $imports,
        array $references,
        array $expectedSymbols,
    ): void {
        $rule = new ExternalDependencyBoundaryRule();

        $index = $this->createIndex();

        $dependencies = new DependencyScanResult(
            imports: $imports,
            references: $references,
        );

        $path = 'consumer/src/ExternalService.php';

        $violations = $rule->validate(
            $index,
            $dependencies,
            $path,
        );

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
                $path,
                $violation->getPath(),
            );

            $this->assertStringContainsString(
                $violation->getSymbol(),
                $violation->getMessage(),
            );

            $actualSymbols[] = $violation->getSymbol();
        }

        $this->assertEqualsCanonicalizing(
            $expectedSymbols,
            $actualSymbols,
        );
    }

    /**
     * Creates the Core symbol index used by the boundary tests.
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
            'Example\UnclassifiedService' => [],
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
