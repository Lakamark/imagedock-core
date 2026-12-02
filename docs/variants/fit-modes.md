# Fit Modes

ImageDock Core provides four fit modes for variant definitions.

| Mode      | Description                                                                                   |
|-----------|-----------------------------------------------------------------------------------------------|
| `Contain` | Fits the entire image within the bounds while preserving its aspect ratio, without upscaling. |
| `Cover`   | Fills the exact target dimensions using a centered crop while preserving the aspect ratio.    |
| `Pad`     | Centers the fitted image on a canvas with the exact target dimensions.                        |
| `Stretch` | Scales each axis independently to the exact target dimensions.                                |

The default fit mode is `FitMode::Contain`.

## Padding

With the included GD engine:

- WebP and PNG use transparent padding.
- JPEG uses white padding.

Custom engines are responsible for implementing their own
transformation behavior.
