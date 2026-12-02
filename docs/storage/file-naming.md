# File Naming Strategies

Local storage supports custom file naming through
`FileNamerInterface`.

## Register a Naming Strategy

```php
$app = ImageDockApplication::fromConfig(
    config: $config,
    fileNamer: $fileNamer,
);
```

The supplied naming strategy must implement:

`ImageDock\Core\Contracts\Storage\Naming\FileNamerInterface`

## Existing Storage

Keep the same naming strategy when reopening existing storage.

Changing the naming strategy may prevent previously stored
images from being located.
