<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tests\DataProviders\Architecture\Validation\ClassificationRuleProvider;
use ImageDock\Tools\Architecture\Symbol\PhpSymbol;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureValidator;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;
use ImageDock\Tools\Architecture\Validation\Rules\ConflictingAttributesRule;
use ImageDock\Tools\Architecture\Validation\Rules\ExtensionPointVisibilityRule;
use ImageDock\Tools\Architecture\Validation\Rules\RequiredClassificationRule;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;

final class ClassificationRulesTest extends TestCase
{
    /**
     * Verifies architectural classification and extension point visibility.
     *
     * @param list<string> $attributes The declared architectural attributes.
     * @param list<string> $expectedRules The expected violation identifiers.
     */
    #[DataProviderExternal(ClassificationRuleProvider::class, 'provide')]
    public function testValidatesClassification(
        array $attributes,
        array $expectedRules,
    ): void {
        $symbol = new PhpSymbol(
            name: 'Example\Service',
            path: 'src/Service.php',
            attributes: $attributes,
        );

        $index = new PhpSymbolIndex();
        $index->add($symbol);

        $validator = new ArchitectureValidator(
            new RequiredClassificationRule(),
            new ConflictingAttributesRule(),
            new ExtensionPointVisibilityRule(),
        );

        $result = $validator->validate($index);

        $actualRules = [];

        foreach ($result->getViolations() as $violation) {
            $actualRules[] = $violation->getRule();

            $this->assertSame(
                $symbol->getName(),
                $violation->getSymbol(),
            );

            $this->assertSame(
                $symbol->getPath(),
                $violation->getPath(),
            );

            $this->assertNotEmpty($violation->getMessage());
        }

        $this->assertSame($expectedRules, $actualRules);
        $this->assertSame($expectedRules === [], $result->isValid());
    }

    /**
     * Verifies that classification rules inspect every indexed symbol.
     */
    public function testValidatesMultipleSymbols(): void
    {
        $index = new PhpSymbolIndex();

        $index->add(new PhpSymbol(
            name: 'Example\FirstService',
            path: 'src/FirstService.php',
            attributes: [],
        ));

        $index->add(new PhpSymbol(
            name: 'Example\ValidService',
            path: 'src/ValidService.php',
            attributes: [PublicApi::class],
        ));

        $index->add(new PhpSymbol(
            name: 'Example\LastService',
            path: 'src/LastService.php',
            attributes: [],
        ));

        $validator = new ArchitectureValidator(
            new RequiredClassificationRule(),
            new ConflictingAttributesRule(),
            new ExtensionPointVisibilityRule(),
        );

        $result = $validator->validate($index);

        $this->assertFalse($result->isValid());

        $this->assertSame(
            [
                'Example\FirstService',
                'Example\LastService',
            ],
            array_map(
                static fn (ArchitectureViolation $violation): string =>
                $violation->getSymbol(),
                $result->getViolations(),
            ),
        );
    }
}
