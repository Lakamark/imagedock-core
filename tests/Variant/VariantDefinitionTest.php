<?php

declare(strict_types=1);

namespace ImageDock\Tests\Variant;

use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Exception\Variant\InvalidVariantDefinitionException;
use ImageDock\Tests\Support\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class VariantDefinitionTest extends BaseTestCase
{
    #[DataProvider('invalidDefinitions')]
    public function testRejectsInvalidField(
        int $width,
        int $height,
        int $quality,
        string $key
    ): void {
        try {
            new VariantDefinition(
                maxWidth: $width,
                maxHeight: $height,
                quality: $quality
            );
        } catch (InvalidVariantDefinitionException $exception) {
            $this->assertSame($key, $exception->key);

            return;
        }

        $this->fail("Expected the variant definition to reject '$key'.");
    }

    /**
     * @return array<string, array{int, int, int, string}>
     */
    public static function invalidDefinitions(): array
    {
        return [
            'zero width' => [0, 120, 80, 'maxWidth'],
            'zero height' => [120, 0, 80, 'maxHeight'],
            'quality below minimum' => [120, 120, -1, 'quality'],
            'quality above maximum' => [120, 120, 101, 'quality'],
        ];
    }
}
