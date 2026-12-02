<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Attributes\PublicApi;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\CustomEngineInterface;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\InternalService;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\PublicSignatureService;
use ImageDock\Tests\Fixtures\Architecture\AttributeScanner\UntaggedService;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndexer;
use PHPUnit\Framework\TestCase;

final class PhpSymbolIndexerTest extends TestCase
{
    /**
     * Verifies that PHP declarations are discovered and indexed
     * with their resolved attributes and source file paths.
     */
    public function testIndexesPhpDeclarations(): void
    {
        $directory = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/AttributeScanner';

        $indexer = new PhpSymbolIndexer();

        $index = $indexer->index($directory);

        $this->assertCount(4, $index->all());

        $internal = $index->get(InternalService::class);
        $public = $index->get(CustomEngineInterface::class);
        $untagged = $index->get(UntaggedService::class);

        $this->assertNotNull($internal);
        $this->assertNotNull($public);
        $this->assertNotNull($untagged);

        $this->assertSame(
            [Internal::class],
            $internal->getAttributes(),
        );

        $this->assertSame(
            [PublicApi::class, ExtensionPoint::class],
            $public->getAttributes(),
        );

        $this->assertSame(
            [],
            $untagged->getAttributes(),
        );

        $this->assertSame(
            realpath($directory . '/InternalService.php'),
            realpath($internal->getPath()),
        );
    }

    /**
     * Verifies that public signature references are associated
     * with their corresponding indexed PHP declaration.
     */
    public function testIndexesPublicSignatureReferences(): void
    {
        $directory = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/AttributeScanner';

        $indexer = new PhpSymbolIndexer();

        $index = $indexer->index($directory);

        $symbol = $index->get(PublicSignatureService::class);

        $this->assertNotNull($symbol);

        $this->assertSame(
            [InternalService::class],
            $symbol->getPublicSignatureReferences(),
        );
    }
}
