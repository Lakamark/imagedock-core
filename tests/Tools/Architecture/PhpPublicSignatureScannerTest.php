<?php

declare(strict_types=1);

namespace ImageDock\Tests\Tools\Architecture;

use ImageDock\Tools\Architecture\Signature\PhpPublicSignatureScanner;
use PHPUnit\Framework\TestCase;

final class PhpPublicSignatureScannerTest extends TestCase
{
    public function testCollectsPublicSignatureReferencesBySymbol(): void
    {
        $path = dirname(__DIR__, 2)
            . '/Fixtures/Architecture/PublicSignatureScanner/PublicSignatures.php.txt';

        $scanner = new PhpPublicSignatureScanner();

        $result = $scanner->scan($path);

        $references = $result->getReferences();

        $this->assertCount(3, $references);

        $this->assertEqualsCanonicalizing(
            [
                'Example\BaseService',
                'Example\ServiceInterface',
                'Example\PublicPropertyType',
                'Example\ProtectedPropertyType',
                'Example\ConstantType',
                'Example\ConstructorType',
                'Example\ParameterType',
                'Example\NullableType',
                'Example\UnionFirst',
                'Example\UnionSecond',
                'Example\IntersectionFirst',
                'Example\IntersectionSecond',
                'Vendor\ExternalService',
                'Example\ReturnType',
                'Example\ProtectedParameterType',
                'Example\ProtectedReturnType',
            ],
            $references['Example\PublicService'],
        );

        $this->assertEqualsCanonicalizing(
            [
                'Example\ParentInterface',
                'Example\InterfaceParameterType',
                'Example\InterfaceReturnType',
            ],
            $references['Example\ServiceInterface'],
        );

        $this->assertSame(
            [],
            $references['Example\EmptyService'],
        );
    }
}
