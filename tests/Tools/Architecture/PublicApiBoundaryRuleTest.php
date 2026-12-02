<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tests\DataProviders\Architecture\Validation\PublicApiBoundaryRuleProvider;
use ImageDock\Tools\Architecture\Symbol\PhpSymbol;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\Rules\PublicApiBoundaryRule;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class PublicApiBoundaryRuleTest extends TestCase
{
    /**
     * @param list<string> $sourceAttributes
     * @param list<string> $targetAttributes
     * @param list<string> $references
     */
    #[DataProviderExternal(
        PublicApiBoundaryRuleProvider::class,
        'provide',
    )]
    public function testValidatesPublicApiBoundary(
        array $sourceAttributes,
        array $targetAttributes,
        array $references,
        int $expectedViolations,
    ): void {
        $rule = new PublicApiBoundaryRule();

        $index = new PhpSymbolIndex();

        $index->add(new PhpSymbol(
            name: 'Example\Source',
            path: 'src/Source.php',
            attributes: $sourceAttributes,
            publicSignatureReferences: $references,
        ));

        $index->add(new PhpSymbol(
            name: 'Example\Target',
            path: 'src/Target.php',
            attributes: $targetAttributes,
        ));

        $violations = $rule->validate($index);

        $this->assertCount($expectedViolations, $violations);

        foreach ($violations as $violation) {
            $this->assertSame(
                'boundary.public_api',
                $violation->getRule(),
            );

            $this->assertSame(
                'Example\Source',
                $violation->getSymbol(),
            );

            $this->assertSame(
                'src/Source.php',
                $violation->getPath(),
            );

            $this->assertStringContainsString(
                'Example\Target',
                $violation->getMessage(),
            );
        }
    }
}
