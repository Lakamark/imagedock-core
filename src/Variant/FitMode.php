<?php

declare(strict_types=1);

namespace ImageDock\Core\Variant;

use ImageDock\Core\Attributes\PublicApi;

/**
 * Defines how an image fits within the target dimensions of a variant.
 */
#[PublicApi]
enum FitMode: string
{
    /**
     * Fit within both dimensions while preserving the aspect ratio.
     *
     * The entire image remains visible without cropping.
     */
    case Contain = 'contain';

    /**
     * Fill the target dimensions while preserving the aspect ratio.
     *
     * Crop the excess image around the center.
     */
    case Cover = 'cover';

    /**
     * Fit the image within the target dimensions without upscaling.
     *
     * Center it on a transparent canvas of the exact target size.
     */
    case Pad = 'pad';

    /**
     * Resize to the exact target dimensions by scaling each axis independently.
     */
    case Stretch = 'stretch';
}
