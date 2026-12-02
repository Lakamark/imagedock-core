<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tools\Architecture\Symbol\PhpSymbol;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndex;
use ImageDock\Tools\Exceptions\Architecture\DuplicateSymbolException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PhpSymbolIndexTest extends TestCase
{
    /**
     * Verifies that a new index contains no symbols.
     */
    public function testStartsWithAnEmptyIndex(): void
    {
        $index = new PhpSymbolIndex();

        $this->assertSame([], $index->all());
        $this->assertFalse($index->has('Example\UnknownService'));
        $this->assertNull($index->get('Example\UnknownService'));
    }

    /**
     * Verifies that registered symbols retain their original metadata.
     */
    public function testRegistersAndRetrievesSymbols(): void
    {
        $index = new PhpSymbolIndex();

        $internal = new PhpSymbol(
            name: 'Example\InternalService',
            path: 'src/InternalService.php',
            attributes: [Internal::class],
        );

        $public = new PhpSymbol(
            name: 'Example\PublicService',
            path: 'src/PublicService.php',
            attributes: [PublicApi::class],
        );

        $index->add($internal);
        $index->add($public);

        $this->assertTrue($index->has('Example\InternalService'));
        $this->assertTrue($index->has('Example\PublicService'));

        $this->assertSame(
            $internal,
            $index->get('Example\InternalService'),
        );

        $this->assertSame(
            $public,
            $index->get('Example\PublicService'),
        );

        $this->assertSame(
            [$internal, $public],
            $index->all(),
        );

        $this->assertSame(
            'Example\InternalService',
            $internal->getName(),
        );

        $this->assertSame(
            'src/InternalService.php',
            $internal->getPath(),
        );

        $this->assertSame(
            [Internal::class],
            $internal->getAttributes(),
        );
    }

    /**
     * Verifies that symbol lookups are case-insensitive.
     */
    public function testResolvesSymbolsRegardlessOfCase(): void
    {
        $index = new PhpSymbolIndex();

        $symbol = new PhpSymbol(
            name: 'Example\InternalService',
            path: 'src/InternalService.php',
            attributes: [Internal::class],
        );

        $index->add($symbol);

        $this->assertTrue(
            $index->has('example\internalservice'),
        );

        $this->assertSame(
            $symbol,
            $index->get('EXAMPLE\INTERNALSERVICE'),
        );

        $this->assertSame(
            'Example\InternalService',
            $symbol->getName(),
        );
    }

    /**
     * Verifies that duplicate symbols are rejected regardless of case,
     * without replacing the previously registered symbol.
     *
     * @param string $duplicateName The duplicate symbol name.
     */
    #[TestWith(['Example\InternalService'])]
    #[TestWith(['example\internalservice'])]
    public function testRejectsDuplicateSymbols(string $duplicateName): void
    {
        $index = new PhpSymbolIndex();

        $original = new PhpSymbol(
            name: 'Example\InternalService',
            path: 'src/InternalService.php',
            attributes: [Internal::class],
        );

        $duplicate = new PhpSymbol(
            name: $duplicateName,
            path: 'src/DuplicateService.php',
            attributes: [PublicApi::class],
        );

        $index->add($original);

        try {
            $index->add($duplicate);

            $this->fail('Expected a duplicate symbol exception.');
        } catch (DuplicateSymbolException $exception) {
            $this->assertStringContainsString(
                $duplicateName,
                $exception->getMessage(),
            );

            $this->assertSame(
                $original,
                $index->get($duplicateName),
            );

            $this->assertSame(
                [$original],
                $index->all(),
            );
        }
    }
}
