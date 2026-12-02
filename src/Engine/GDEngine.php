<?php

declare(strict_types=1);

namespace ImageDock\Core\Engine;

use GdImage;
use ImageDock\Core\Attributes\Internal;
use ImageDock\Core\Contracts\Engine\ImageEngineInterface;
use ImageDock\Core\DTO\Storage\StoredImage;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Exception\Engine\UnsupportedEngineException;
use ImageDock\Core\Exception\Variant\VariantGenerationException;
use ImageDock\Core\Variant\FitMode;
use ImageDock\Core\Variant\OutputFormat;

#[Internal]
final class GDEngine implements ImageEngineInterface
{
    public function isSupported(): bool
    {
        return extension_loaded('gd');
    }

    /**
     * Transform the original according to the fit mode and encode it as PNG.
     *
     * @throws UnsupportedEngineException If the GD extension is unavailable.
     * @throws VariantGenerationException If the variant cannot be generated.
     */
    public function transform(StoredImage $original, VariantDefinition $definition): StoredImage
    {
        if (!$this->isSupported()) {
            throw new UnsupportedEngineException(
                engineName: 'GD',
                reason: 'The PHP extension ext-gd is not loaded.',
            );
        }

        $width = $definition->maxWidth;
        $height = $definition->maxHeight;

        if ($width < 1 || $height < 1) {
            throw new VariantGenerationException('The target dimensions must be positive.');
        }

        $source = $this->decode($original->bytes);

        $image = match ($definition->mode) {
            FitMode::Contain => $this->resizeContain($source, $width, $height),
            FitMode::Cover => $this->resizeCover($source, $width, $height),
            FitMode::Pad => $this->resizePad($source, $width, $height),
            FitMode::Stretch => $this->scaleToDimensions($source, $width, $height),
        };

        return $this->encode(
            $image,
            $definition->outputFormat,
            $definition->quality
        );
    }

    /**
     * Decode the original image bytes.
     *
     * @throws VariantGenerationException If GD cannot decode the image.
     */
    private function decode(string $bytes): GdImage
    {
        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new VariantGenerationException('GD could not decode the original image.');
        }

        return $image;
    }

    /**
     * Fit the entire image within the target bounds without upscaling.
     *
     * @throws VariantGenerationException If GD cannot resize the image.
     */
    private function resizeContain(GdImage $source, int $maxWidth, int $maxHeight): GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1.0, $maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));

        $image = @imagescale($source, $width, $height);

        if ($image === false) {
            throw new VariantGenerationException('GD could not resize the original image.');
        }

        return $image;
    }

    /**
     * Resize a centered crop to fill the exact target dimensions.
     *
     * @param positive-int $width Target width in pixels.
     * @param positive-int $height Target height in pixels.
     *
     * @throws VariantGenerationException If GD cannot allocate the target image.
     */
    private function resizeCover(GdImage $source, int $width, int $height): GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $cropWidth = max(1, (int) round(min($sourceWidth, $sourceHeight * ($width / $height))));
        $cropHeight = max(1, (int) round(min($sourceHeight, $sourceWidth * ($height / $width))));
        $sourceX = intdiv($sourceWidth - $cropWidth, 2);
        $sourceY = intdiv($sourceHeight - $cropHeight, 2);

        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            throw new VariantGenerationException('GD could not allocate the target image.');
        }

        imagealphablending($image, false);
        imagecopyresampled(
            $image,
            $source,
            0,
            0,
            $sourceX,
            $sourceY,
            $width,
            $height,
            $cropWidth,
            $cropHeight,
        );

        return $image;
    }

    /**
     * Center the fitted image on a transparent canvas of the exact target size.
     *
     * @param positive-int $width Target width in pixels.
     * @param positive-int $height Target height in pixels.
     *
     * @throws VariantGenerationException If GD cannot resize the image or create the canvas.
     */
    private function resizePad(GdImage $source, int $width, int $height): GdImage
    {
        $fitted = $this->resizeContain($source, $width, $height);
        $fittedWidth = imagesx($fitted);
        $fittedHeight = imagesy($fitted);

        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            throw new VariantGenerationException('GD could not allocate the padding canvas.');
        }

        imagealphablending($canvas, false);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

        if ($transparent === false) {
            throw new VariantGenerationException('GD could not allocate the transparent padding color.');
        }

        imagefill($canvas, 0, 0, $transparent);
        imagecopy(
            $canvas,
            $fitted,
            intdiv($width - $fittedWidth, 2),
            intdiv($height - $fittedHeight, 2),
            0,
            0,
            $fittedWidth,
            $fittedHeight,
        );

        return $canvas;
    }

    /**
     * Scale the image to the given width and height.
     *
     * @param positive-int $width Output width in pixels.
     * @param positive-int $height Output height in pixels.
     *
     * @throws VariantGenerationException If GD cannot resize the image.
     */
    private function scaleToDimensions(GdImage $source, int $width, int $height): GdImage
    {
        $image = @imagescale($source, $width, $height);

        if ($image === false) {
            throw new VariantGenerationException('GD could not resize the original image.');
        }

        return $image;
    }

    /**
     * Encode the transformed image in the requested format.
     *
     * @throws VariantGenerationException If GD cannot encode the image.
     */
    private function encode(
        GdImage $image,
        OutputFormat $format,
        int $quality
    ): StoredImage {
        if ($format === OutputFormat::Jpeg) {
            $image = $this->flattenOnWhite($image);
        } else {
            imagesavealpha($image, true);
        }

        if (!ob_start()) {
            throw new VariantGenerationException('Could not start the image output buffer.');
        }

        try {
            $encoded = match ($format) {
                OutputFormat::Png => @imagepng($image),
                OutputFormat::WebP => @imagewebp($image, quality: $quality),
                OutputFormat::Jpeg => @imagejpeg($image, quality: $quality),
            };

            $bytes = ob_get_contents();

            if (!$encoded || $bytes === false || $bytes === '') {
                throw new VariantGenerationException("GD could not encode the variant as {$format->value}.");
            }

            return new StoredImage($bytes, $format->value);
        } finally {
            ob_end_clean();
        }
    }

    /**
     * Composite the source image over an opaque white background for JPEG.
     *
     * @throws VariantGenerationException If GD cannot allocate the JPEG canvas.
     */
    private function flattenOnWhite(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            throw new VariantGenerationException('GD could not allocate the JPEG canvas.');
        }

        imagefill($canvas, 0, 0, 0xFFFFFF);
        imagealphablending($canvas, true);
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        return $canvas;
    }
}
