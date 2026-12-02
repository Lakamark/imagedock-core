<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tools\Architecture\Dependency\DependencyScanResult;
use PHPUnit\Framework\TestCase;

final class DependencyScanResultTest extends TestCase
{
    /**
     * Tests that imports and class references are stored separately.
     */
    public function testKeepsImportsAndReferencesSeparate(): void
    {
        $result = new DependencyScanResult(
            imports: [
                'App\Services',
            ],
            references: [
                'App\Services\ImageService',
            ],
        );

        $this->assertSame(
            ['App\Services'],
            $result->getImports(),
        );

        $this->assertSame(
            ['App\Services\ImageService'],
            $result->getReferences(),
        );
    }

    /**
     * Tests that a dependency scan result accepts empty collections.
     */
    public function testAcceptsEmptyCollections(): void
    {
        $result = new DependencyScanResult(
            imports: [],
            references: [],
        );

        $this->assertSame([], $result->getImports());
        $this->assertSame([], $result->getReferences());
    }
}
