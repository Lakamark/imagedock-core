# Output Formats

The included GD engine supports the following output formats.

| Format | Media type   | Quality                     |
|--------|--------------|-----------------------------|
| WebP   | `image/webp` | 0–100                       |
| PNG    | `image/png`  | Default encoder compression |
| JPEG   | `image/jpeg` | 0–100                       |

## Defaults

- Output format: WebP.
- Quality: 80.

## Engine Compatibility

Available output formats depend on the selected image engine
and its runtime environment.

The GD extension must support the requested output format.
