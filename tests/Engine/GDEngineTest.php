<?php

declare(strict_types=1);

namespace ImageDock\Tests\Engine;

use GdImage;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Engine\GDEngine;
use ImageDock\Core\Exception\Variant\VariantGenerationException;
use ImageDock\Core\Variant\FitMode;
use ImageDock\Core\Variant\OutputFormat;
use ImageDock\Tests\Support\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class GDEngineTest extends BaseTestCase
{
    public function testResizesPngToFitWithinBounds(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            mode: FitMode::Contain,
            outputFormat: OutputFormat::Png
        );

        $variant = new GDEngine()->transform($original, $definition);
        $size = getimagesizefromstring($variant->bytes);

        $this->assertIsArray($size);
        $this->assertSame([120, 40], [$size[0], $size[1]]);
        $this->assertSame('image/png', $size['mime']);
        $this->assertSame($size['mime'], $variant->mediaType);
    }

    public function testRejectsImageBytesThatGdCannotDecode(): void
    {
        $engine = new GDEngine();
        $original = new StoredImage('invalid PNG bytes', 'image/png');
        $definition = new VariantDefinition(maxWidth: 120, maxHeight: 120);

        $this->expectException(VariantGenerationException::class);
        $this->expectExceptionMessageIs('GD could not decode the original image.');

        $engine->transform($original, $definition);
    }

    public function testCoverFillsTheTargetDimensions(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            mode: FitMode::Cover,
        );

        $variant = new GDEngine()->transform($original, $definition);
        $size = getimagesizefromstring($variant->bytes);

        $this->assertIsArray($size);
        $this->assertSame([120, 120], [$size[0], $size[1]]);
    }

    public function testCoverKeepsTheCenteredRegion(): void
    {
        $source = imagecreatetruecolor(240, 80);
        $this->assertInstanceOf(GdImage::class, $source);

        $red = 0xFF0000;
        $green = 0x00FF00;

        imagefill($source, 0, 0, $red);
        imagefilledrectangle($source, 80, 0, 159, 79, $green);

        ob_start();

        try {
            imagepng($source);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertIsString($bytes);

        $variant = new GDEngine()->transform(
            new StoredImage($bytes, 'image/png'),
            new VariantDefinition(
                maxWidth: 120,
                maxHeight: 120,
                mode: FitMode::Cover,
                outputFormat: OutputFormat::Png
            ),
        );

        $result = imagecreatefromstring($variant->bytes);
        $this->assertInstanceOf(GdImage::class, $result);

        $this->assertSame($green, imagecolorat($result, 0, 60));
        $this->assertSame($green, imagecolorat($result, 119, 60));
    }

    public function testPadCentersImageOnTransparentCanvas(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            mode: FitMode::Pad,
        );

        $variant = new GDEngine()->transform($original, $definition);
        $result = imagecreatefromstring($variant->bytes);

        $this->assertInstanceOf(GdImage::class, $result);
        $this->assertSame([120, 120], [imagesx($result), imagesy($result)]);

        foreach ([39 => 127, 40 => 0, 79 => 0, 80 => 127] as $row => $expectedAlpha) {
            $pixel = imagecolorat($result, 0, $row);
            $this->assertIsInt($pixel);

            $color = imagecolorsforindex($result, $pixel);
            $this->assertSame($expectedAlpha, $color['alpha'], "Unexpected alpha at row $row.");
        }
    }

    public function testStretchResizesToExactDimensions(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            mode: FitMode::Stretch,
        );

        $variant = new GDEngine()->transform($original, $definition);
        $result = imagecreatefromstring($variant->bytes);

        $this->assertInstanceOf(GdImage::class, $result);
        $this->assertSame([120, 120], [imagesx($result), imagesy($result)]);
    }

    public function testEncodesVariantAsWebPWhenRequested(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            outputFormat: OutputFormat::WebP,
        );

        $variant = new GDEngine()->transform($original, $definition);
        $info = getimagesizefromstring($variant->bytes);

        $this->assertIsArray($info);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame($info['mime'], $variant->mediaType);
    }

    public function testEncodesVariantAsJpegWhenRequested(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            outputFormat: OutputFormat::Jpeg,
        );

        $variant = new GDEngine()->transform($original, $definition);
        $info = getimagesizefromstring($variant->bytes);

        $this->assertIsArray($info);
        $this->assertSame('image/jpeg', $info['mime']);
        $this->assertSame($info['mime'], $variant->mediaType);
    }

    public function testPadUsesWhiteBackgroundForJpegOutput(): void
    {
        $original = new StoredImage($this->readImageFixture(), 'image/png');
        $definition = new VariantDefinition(
            maxWidth: 120,
            maxHeight: 120,
            mode: FitMode::Pad,
            outputFormat: OutputFormat::Jpeg,
        );

        $variant = new GDEngine()->transform($original, $definition);
        $result = imagecreatefromstring($variant->bytes);

        $this->assertInstanceOf(GdImage::class, $result);

        foreach ([10, 110] as $row) {
            $pixel = imagecolorat($result, 60, $row);
            $this->assertIsInt($pixel);

            $color = imagecolorsforindex($result, $pixel);

            foreach (['red', 'green', 'blue'] as $channel) {
                $this->assertGreaterThanOrEqual(250, $color[$channel]);
            }
        }
    }

    public function testUsesConfiguredQualityForWebPAndJpeg(): void
    {
        $engine = new GDEngine();
        $original = new StoredImage($this->readImageFixture(), 'image/png');

        foreach ([OutputFormat::WebP, OutputFormat::Jpeg] as $format) {
            $low = $engine->transform(
                $original,
                new VariantDefinition(120, 120, outputFormat: $format, quality: 10),
            );
            $high = $engine->transform(
                $original,
                new VariantDefinition(120, 120, outputFormat: $format, quality: 90),
            );

            $this->assertNotSame($low->bytes, $high->bytes, "Quality was ignored for $format->value.");
        }
    }

    #[DataProvider('fitModes')]
    public function testProducesExpectedDimensions(FitMode $mode, int $width, int $height): void
    {
        $variant = $this->renderFixture($mode, OutputFormat::Png);
        $info = getimagesizefromstring($variant->bytes);

        $this->assertIsArray($info);
        $this->assertSame([$width, $height], [$info[0], $info[1]]);
    }

    /**
     * @return array<string, array{FitMode, int, int}>
     */
    public static function fitModes(): array
    {
        return [
            'contain' => [FitMode::Contain, 120, 40],
            'cover' => [FitMode::Cover, 120, 120],
            'pad' => [FitMode::Pad, 120, 120],
            'stretch' => [FitMode::Stretch, 120, 120],
        ];
    }

    #[DataProvider('outputFormats')]
    public function testEncodesInRequestedFormat(OutputFormat $format): void
    {
        $variant = $this->renderFixture(FitMode::Contain, $format);
        $info = getimagesizefromstring($variant->bytes);

        $this->assertIsArray($info);
        $this->assertSame($format->value, $info['mime']);
        $this->assertSame($info['mime'], $variant->mediaType);
    }

    /**
     * @return array<string, array{OutputFormat}>
     */
    public static function outputFormats(): array
    {
        return [
            'PNG' => [OutputFormat::Png],
            'WebP' => [OutputFormat::WebP],
            'JPEG' => [OutputFormat::Jpeg],
        ];
    }

    private function renderFixture(FitMode $mode, OutputFormat $format): StoredImage
    {
        return new GDEngine()->transform(
            new StoredImage($this->readImageFixture(), 'image/png'),
            new VariantDefinition(120, 120, mode: $mode, outputFormat: $format),
        );
    }
}
