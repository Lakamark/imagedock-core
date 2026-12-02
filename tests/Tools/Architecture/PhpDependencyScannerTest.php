<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tests\DataProviders\Architecture\DependencyScanner\ClassReferenceDependencyProvider;
use ImageDock\Tests\DataProviders\Architecture\DependencyScanner\ContextualDependencyProvider;
use ImageDock\Tests\DataProviders\Architecture\DependencyScanner\ImportDependencyProvider;
use ImageDock\Tests\DataProviders\Architecture\DependencyScanner\SourceFileDependencyProvider;
use ImageDock\Tests\DataProviders\Architecture\DependencyScanner\StructuralDependencyProvider;
use ImageDock\Tests\DataProviders\Architecture\DependencyScanner\TypeDependencyProvider;
use ImageDock\Tools\Architecture\Discovery\PhpDependencyScanner;
use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;
use PhpParser\Error;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Random\RandomException;

final class PhpDependencyScannerTest extends TestCase
{
    /**
     * Tests that scanning a nonexistent source file throws an exception.
     */
    public function testRejectsNonexistentFile(): void
    {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/DependencyScanner/Nonexistent.php';

        $scanner = new PhpDependencyScanner();

        $this->expectException(SourceFileReadException::class);
        $this->expectExceptionMessageIs(
            "Could not read the PHP source file: $path",
        );

        $scanner->scan($path);
    }

    /**
     * Tests that invalid PHP syntax results in a parsing exception
     * while preserving the original parser error.
     * @throws RandomException
     */
    public function testRejectsInvalidPhpSyntax(): void
    {
        $path = sys_get_temp_dir()
            . '/imagedock-' . bin2hex(random_bytes(8)) . '.php';

        file_put_contents($path, '<?php class {');

        try {
            $scanner = new PhpDependencyScanner();

            $scanner->scan($path);

            $this->fail('Expected a source file parsing exception.');
        } catch (SourceFileParseException $exception) {
            $this->assertSame(
                "Could not parse the PHP source file: $path",
                $exception->getMessage(),
            );

            $this->assertInstanceOf(
                Error::class,
                $exception->getPrevious(),
            );
        } finally {
            unlink($path);
        }
    }

    /**
     * Tests that successive scans do not share imports or class references
     * and that subsequent scans do not alter previous results.
     */
    public function testKeepsSuccessiveScansIndependent(): void
    {
        $directory = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/DependencyScanner';

        $scanner = new PhpDependencyScanner();

        $first = $scanner->scan(
            $directory . '/UnusedImport.php.txt',
        );

        $second = $scanner->scan(
            $directory . '/FullyQualifiedInstantiation.php',
        );

        $third = $scanner->scan(
            $directory . '/EmptyPhpFile.php',
        );

        $fourth = $scanner->scan(
            $directory . '/UnusedImport.php.txt',
        );

        $this->assertSame(
            ['ImageDock\Core\ImageDockCore'],
            $first->getImports(),
        );

        $this->assertSame([], $first->getReferences());

        $this->assertSame([], $second->getImports());

        $this->assertSame(
            [
                'ImageDock\Tests\Fixtures\Architecture\DependencyScanner\Symbols\ExampleService',
            ],
            $second->getReferences(),
        );

        $this->assertSame([], $third->getImports());
        $this->assertSame([], $third->getReferences());

        $this->assertSame(
            $first->getImports(),
            $fourth->getImports(),
        );

        $this->assertSame(
            $first->getReferences(),
            $fourth->getReferences(),
        );
    }

    /**
     * Tests that a zero-byte source file has no imports or class references.
     *
     * @throws RandomException
     */
    public function testReturnsNoDependenciesForEmptyFile(): void
    {
        $path = sys_get_temp_dir()
            . '/imagedock-' . bin2hex(random_bytes(8)) . '.php';

        file_put_contents($path, '');

        try {
            $scanner = new PhpDependencyScanner();

            $result = $scanner->scan($path);

            $this->assertSame([], $result->getImports());
            $this->assertSame([], $result->getReferences());
        } finally {
            unlink($path);
        }
    }

    /**
     * Tests that scanning a directory instead of a source file
     * throws a source file read exception.
     */
    public function testRejectsDirectoryAsSourceFile(): void
    {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/DependencyScanner';

        $scanner = new PhpDependencyScanner();

        $this->expectException(SourceFileReadException::class);
        $this->expectExceptionMessageIs(
            "Could not read the PHP source file: $path",
        );

        $scanner->scan($path);
    }

    /**
     * Tests that name resolution errors are reported as source file
     * parsing exceptions.
     */
    public function testRejectsConflictingImportAliases(): void
    {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/DependencyScanner/'
            . 'ConflictingImports.php.txt';

        $scanner = new PhpDependencyScanner();

        $this->expectException(SourceFileParseException::class);

        $this->expectExceptionMessageIs(
            "Could not parse the PHP source file: $path",
        );

        $scanner->scan($path);
    }

    /**
     * Tests that dependency scanning preserves the source file contents.
     */
    public function testPreservesSourceFileContents(): void
    {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/DependencyScanner/NamespaceAlias.php';

        $original = file_get_contents($path);

        $this->assertNotFalse($original);

        $scanner = new PhpDependencyScanner();

        $scanner->scan($path);

        $this->assertSame(
            $original,
            file_get_contents($path),
        );
    }

    /**
     * Tests dependency discovery across different PHP syntax scenarios.
     *
     * @param string $fixture The relative fixture path.
     * @param list<string> $expectedImports The expected import declarations.
     * @param list<string> $expectedReferences The expected class references.
     */
    #[DataProviderExternal(ImportDependencyProvider::class, 'provide')]
    #[DataProviderExternal(ClassReferenceDependencyProvider::class, 'provide')]
    #[DataProviderExternal(TypeDependencyProvider::class, 'provide')]
    #[DataProviderExternal(StructuralDependencyProvider::class, 'provide')]
    #[DataProviderExternal(ContextualDependencyProvider::class, 'provide')]
    #[DataProviderExternal(SourceFileDependencyProvider::class, 'provide')]
    public function testDetectsDependencies(
        string $fixture,
        array $expectedImports,
        array $expectedReferences,
    ): void {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/DependencyScanner/'
            . $fixture;

        $scanner = new PhpDependencyScanner();

        $result = $scanner->scan($path);

        $this->assertSame(
            $expectedImports,
            $result->getImports(),
        );

        $this->assertSame(
            $expectedReferences,
            $result->getReferences(),
        );
    }
}
