# ImageDock Core

> [!WARNING]
> **1.0 Early Access.** The alpha is intended for integration testing.
> The public API, configuration, and storage layout may change before
> 1.0.0. Production use is discouraged.

ImageDock Core is an extensible, framework-independent PHP library
for storing original images, generating named variants,
retrieving them on demand, and integrating image lifecycle events
into external applications.

## Features

- Store and retrieve original images.
- Generate, retrieve, and regenerate named variants.
- Discover configured variant names.
- List stored originals and variants.
- Delete originals and their associated variants.
- Delete individual variants.
- Built-in GD image engine.
- WebP, PNG, and JPEG output.
- Custom image engines and variant generators.
- Local storage and custom storage adapters.
- Configurable file naming strategies.
- PSR-14 compatible event dispatcher.
- Manual and attribute-based listener registration.
- Event subscribers with priority-based execution.
- Custom event dispatching.
- Synchronous image lifecycle events.
- Optional integration with external PSR-14 event dispatchers.

## Requirements

- PHP 8.5 (`^8.5` in Composer).
- Composer 2.
- PHP GD with support for the image formats used by the built-in engine.

Storing and retrieving images does not require an image engine.

The event system does not require a specific PHP framework
or dependency injection container.

## Installation

Follow the [installation guide](../README.md#installation) for the
tagged alpha and the Composer setup for Packagist or direct installation from GitHub.

## Quick Start

Save this script next to your application’s `vendor/` directory and a local `photo.png` file.

```php
<?php

declare(strict_types=1);

use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;

require __DIR__ . '/vendor/autoload.php';

$app = ImageDockApplication::fromConfig(
    new ApplicationConfig(
        storageRoot: __DIR__ . '/storage/images',
    ),
);

$originalId = $app->storeOriginalFromFile(__DIR__ . '/photo.png');
$original = $app->getOriginal($originalId);
```

## Event System

ImageDock provides a lightweight, synchronous event system
based on the [PSR-14 Event Dispatcher standard](https://www.php-fig.org/psr/psr-14/).

Consumers can register listeners and subscribers, dispatch
custom events, and react to successful image lifecycle operations.

### Lifecycle Events

| Event | Published after |
| --- | --- |
| `OriginalStoredEvent` | Successful original storage. |
| `OriginalDeletedEvent` | Successful original and associated variant deletion. |
| `VariantGeneratedEvent` | Successful variant generation or regeneration and persistence. |
| `VariantDeletedEvent` | Successful individual variant deletion. |

Read operations, listing operations, and configuration discovery
do not publish lifecycle events.

Returning an existing stored variant without generation does
not publish a lifecycle event.

### Application Integration

Both application factory methods accept an optional
PSR-14 event dispatcher.

```php
use ImageDock\Core\Application\ApplicationConfig;
use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\Event\EventDispatcher;
use ImageDock\Core\Event\ListenerProvider;
use ImageDock\Core\Event\Original\OriginalStoredEvent;

$provider = new ListenerProvider();

$provider->addListener(
    OriginalStoredEvent::class,
    static function (OriginalStoredEvent $event): void {
        echo "Original stored: {$event->originalId}\n";
    },
);

$dispatcher = new EventDispatcher($provider);

$app = ImageDockApplication::fromConfig(
    config: new ApplicationConfig(
        storageRoot: __DIR__ . '/storage/images',
    ),
    eventDispatcher: $dispatcher,
);
```

Consumers may use ImageDock's built-in dispatcher or provide
their own PSR-14 compatible implementation.

When no dispatcher is supplied, ImageDock creates its own
dispatcher with an empty listener provider.

### Event Publication Guarantees

Lifecycle events are published synchronously after the
corresponding storage operation reports successful completion.

Exceptions thrown during event dispatch are propagated
to the application caller.

A listener failure does not automatically roll back
a completed storage operation.

See [Lifecycle events](events/lifecycle-events.md) for
detailed behavior, publication guarantees, and limitations.

## Architecture

`ImageDockApplication` is the supported public application entry point.

ImageDock Core distinguishes between public APIs, supported
extension points, and internal implementation details.

Architecture validation tools enforce these boundaries through
static source analysis during development.

External consumers should use the documented public APIs and
extension contracts rather than depend on internal components.

## Documentation

### Application

- [Application API](application/README.md)
- [Application configuration](application/configuration.md)
- [Discovering configured variants](application/configured-variants.md)
- [Application migration guide](application/migration.md)

### Image Operations

- [Managing originals](originals/managing-originals.md)
- [Managing variants](variants/managing-variants.md)
- [Fit modes](variants/fit-modes.md)
- [Output formats](variants/output-formats.md)

### Storage

- [Local storage](storage/local-storage.md)
- [Custom storage adapters](storage/custom-storage.md)

### Image Engines

- [GD engine](engines/gd-engine.md)
- [Custom image engines](engines/custom-engines.md)

### Event System

- [Event system overview](events/overview.md)
- [Event dispatcher](events/dispatcher.md)
- [Event listeners](events/listeners.md)
- [Event subscribers](events/subscribers.md)
- [Listener priorities](events/priorities.md)
- [Event propagation](events/propagation.md)
- [Lifecycle events](events/lifecycle-events.md)

### Architecture

- [Core architecture](architecture/core.md)
- [Architecture classification](architecture/classification.md)
- [Architecture validation](architecture/validation.md)
- [Cross-project architecture validation](architecture/cross-project-validation.md)

## Development

```sh
composer install
composer check
```

The `composer check` command runs PHPUnit, PHP_CodeSniffer,
PHPStan, and internal architecture validation.

Architecture validation can also be executed independently:

```sh
composer architecture
```

External architecture validation is available from a Core
development checkout with its development dependencies installed.

See [Architecture Validation](architecture/validation.md)
for internal and external validation commands.

The GD tests require PNG, WebP, and JPEG support.

## License

ImageDock Core is licensed under the [MIT License](../LICENSE).

---

[Back to repository README](../README.md)
