# Custom Image Engines

ImageDock Core allows developers to provide their own image
processing engines.

## Engine Contract

A custom engine must implement:

`ImageDock\Core\Contracts\Engine\ImageEngineInterface`

The interface defines two methods:

- `isSupported()`: reports whether the engine can run in the
  current environment.
- `transform()`: transforms a stored image according to a
  variant definition.

## Register a Custom Engine

Pass an instance of your engine as `$engine` and a configured storage
adapter as `$storage`.

```php
use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Variant\VariantGenerator;

$generator = new VariantGenerator(
    new VariantDefinition(
        maxWidth: 120,
        maxHeight: 120,
    ),
    $engine,
);

$app = ImageDockApplication::withStorage(
    storage: $storage,
    variantGenerators: [
        'thumbnail' => $generator,
    ],
);
```

## Custom Variant Generators

Developers can also provide their own implementations of
`VariantGeneratorInterface`.

Explicit generators take precedence over variant definitions
with the same name when using `fromConfig()`.

The Core does not require custom generators to use the
included GD engine.
