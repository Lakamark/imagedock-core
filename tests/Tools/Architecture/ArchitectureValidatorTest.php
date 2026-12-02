<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Architecture\Validation\ArchitectureRuleInterface;
use ImageDock\Tools\Architecture\Validation\ArchitectureValidator;
use ImageDock\Tools\Architecture\Validation\ArchitectureViolation;
use PHPUnit\Framework\TestCase;

final class ArchitectureValidatorTest extends TestCase
{
    /**
     * Verifies that validation succeeds when no violations are reported.
     */
    public function testAcceptsArchitectureWithoutViolations(): void
    {
        $index = new PhpSymbolIndex();

        $rule = $this->createMock(ArchitectureRuleInterface::class);

        $rule->expects($this->once())
            ->method('validate')
            ->with($index)
            ->willReturn([]);

        $validator = new ArchitectureValidator($rule);

        $result = $validator->validate($index);

        $this->assertTrue($result->isValid());
        $this->assertSame([], $result->getViolations());
    }

    /**
     * Verifies that violations from multiple rules are aggregated
     * without interrupting the validation process.
     */
    public function testAggregatesViolationsFromAllRules(): void
    {
        $index = new PhpSymbolIndex();

        $firstViolation = new ArchitectureViolation(
            rule: 'classification.required',
            symbol: 'Example\FirstService',
            path: 'src/FirstService.php',
            message: 'Missing architectural classification.',
        );

        $secondViolation = new ArchitectureViolation(
            rule: 'classification.conflict',
            symbol: 'Example\SecondService',
            path: 'src/SecondService.php',
            message: 'Conflicting architectural attributes.',
        );

        $firstRule = $this->createMock(
            ArchitectureRuleInterface::class,
        );

        $firstRule->expects($this->once())
            ->method('validate')
            ->with($index)
            ->willReturn([$firstViolation]);

        $secondRule = $this->createMock(
            ArchitectureRuleInterface::class,
        );

        $secondRule->expects($this->once())
            ->method('validate')
            ->with($index)
            ->willReturn([$secondViolation]);

        $validator = new ArchitectureValidator(
            $firstRule,
            $secondRule,
        );

        $result = $validator->validate($index);

        $this->assertFalse($result->isValid());

        $this->assertSame(
            [$firstViolation, $secondViolation],
            $result->getViolations(),
        );
    }

    /**
     * Verifies that validation without registered rules is valid.
     */
    public function testAcceptsEmptyRuleSet(): void
    {
        $validator = new ArchitectureValidator();

        $result = $validator->validate(new PhpSymbolIndex());

        $this->assertTrue($result->isValid());
        $this->assertSame([], $result->getViolations());
    }
}
