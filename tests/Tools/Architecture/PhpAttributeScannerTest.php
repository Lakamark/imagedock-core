<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Tests\DataProviders\Architecture\AttributeScanner\DeclarationAttributeProvider;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\InternalService;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\UntaggedService;
use ImageDock\Tools\Architecture\Attribute\PhpAttributeScanner;
use ImageDock\Tools\Exceptions\Architecture\DuplicateSymbolException;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PhpAttributeScannerTest extends TestCase
{
    /**
     * Verifies that duplicate declarations cannot silently overwrite
     * previously collected declaration metadata.
     */
    #[TestWith(['DuplicateDeclarations.php.txt', 'Example\DuplicateService'])]
    #[TestWith(['CaseInsensitiveDuplicateDeclarations.php.txt', 'Example\duplicateservice'])]
    public function testRejectsDuplicateDeclarations(
        string $fixture,
        string $expectedName,
    ): void {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/AttributeScanner/'
            . $fixture;

        $scanner = new PhpAttributeScanner();

        $this->expectException(DuplicateSymbolException::class);
        $this->expectExceptionMessageMatches(
            '/' . preg_quote($expectedName, '/') . '/',
        );

        $scanner->scan($path);
    }

    /**
     * Verifies that named PHP declarations are associated with their attributes.
     *
     * @param string $fixture The source fixture filename.
     * @param array<string, list<string>> $expectedDeclarations
     *     The expected declarations and their resolved attribute names.
     */
    #[DataProviderExternal(DeclarationAttributeProvider::class, 'provide')]
    public function testDetectsDeclarationAttributes(
        string $fixture,
        array $expectedDeclarations,
    ): void {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/AttributeScanner/'
            . $fixture;

        $scanner = new PhpAttributeScanner();

        $result = $scanner->scan($path);

        $this->assertSame(
            $expectedDeclarations,
            $result->getDeclarations(),
        );
    }

    public function testKeepsSuccessiveScansIndependent(): void
    {
        $directory = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/AttributeScanner';

        $scanner = new PhpAttributeScanner();

        $first = $scanner->scan($directory . '/InternalService.php');
        $second = $scanner->scan($directory . '/UntaggedService.php');
        $third = $scanner->scan($directory . '/InternalService.php');

        $this->assertSame(
            [
                InternalService::class => [
                    Internal::class,
                ],
            ],
            $first->getDeclarations(),
        );

        $this->assertSame(
            [
                UntaggedService::class => [],
            ],
            $second->getDeclarations(),
        );

        $this->assertSame(
            $first->getDeclarations(),
            $third->getDeclarations(),
        );
    }
}
