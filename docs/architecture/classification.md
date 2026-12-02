# Architecture Classification

ImageDock Core uses PHP attributes to explicitly classify its architectural symbols and distinguish its supported public
API from internal implementation details.

These classifications define architectural boundaries, extension contracts, and backward compatibility expectations.

## Classification Attributes

The classification attributes are defined in the `ImageDock\Core\Attributes` namespace.

| Attribute        | Purpose                                            |
|------------------|----------------------------------------------------|
| `Internal`       | Identifies an internal implementation detail.      |
| `PublicApi`      | Identifies a symbol exposed to external consumers. |
| `ExtensionPoint` | Identifies a supported extension contract.         |

Every discovered Core symbol must declare either `Internal` or `PublicApi`.

### Internal

The `Internal` attribute identifies implementation details that are not part of the supported public API.

```php
use ImageDock\Core\Attributes\Internal;

#[Internal]
final class InternalService
{
}
```

Internal symbols:

- Must not be exposed through public API signatures.
- Must not be directly referenced by external consumers.
- May evolve without public API compatibility guarantees.
- May be reorganized, replaced, or removed as the implementation evolves.

Internal symbols remain technically accessible through PHP. The attribute expresses an architectural restriction rather
than a runtime access restriction.

### PublicApi

The `PublicApi` attribute identifies symbols intended for external consumers.

```php
use ImageDock\Core\Attributes\PublicApi;

#[PublicApi]
final class PublicService
{
}
```

Public API symbols may include:

- Application entry points.
- Configuration objects.
- Data transfer objects.
- Enumerations.
- Public exceptions.
- Supported implementations.
- Extension contracts.

Public API signatures must not expose internal Core symbols.

A symbol classified as `PublicApi` is not necessarily intended to be extended or implemented by external consumers.

### ExtensionPoint

The `ExtensionPoint` attribute identifies a supported contract through which external consumers may extend ImageDock.

```php
use ImageDock\Core\Attributes\ExtensionPoint;
use ImageDock\Core\Attributes\PublicApi;

#[PublicApi]
#[ExtensionPoint]
interface CustomServiceInterface
{
}
```

An extension point must also declare `PublicApi`.

External consumers may implement supported extension contracts without depending on internal implementation details.

External implementations are not required to declare ImageDock classification attributes.

## Classification Combinations

| Internal | PublicApi | ExtensionPoint | Valid |
|----------|-----------|----------------|-------|
| No       | No        | No             | No    |
| Yes      | No        | No             | Yes   |
| No       | Yes       | No             | Yes   |
| No       | Yes       | Yes            | Yes   |
| Yes      | Yes       | No             | No    |
| No       | No        | Yes            | No    |
| Yes      | No        | Yes            | No    |
| Yes      | Yes       | Yes            | No    |

`Internal` and `PublicApi` are mutually exclusive.

`ExtensionPoint` requires `PublicApi`.

## Supported Extension Points

ImageDock Core currently exposes the following extension contracts:

| Contract                    | Responsibility                           |
|-----------------------------|------------------------------------------|
| `ImageEngineInterface`      | Image transformation engines.            |
| `StorageInterface`          | Original and variant storage operations. |
| `StorageListingInterface`   | Optional storage listing capabilities.   |
| `FileNamerInterface`        | File naming strategies.                  |
| `VariantGeneratorInterface` | Variant generation strategies.           |

Custom implementations must respect the documented behavior of their corresponding contracts.

The ability to provide a custom implementation does not imply that mandatory architectural or security requirements may
be bypassed through supported configuration.

## Application Boundary

`ImageDockApplication` is the supported application entry point for external consumers.

The internal `ImageDockCore` class is responsible for coordinating Core operations and must not be directly instantiated
or referenced by external consumers.

Applications must be created through the supported factory methods:

- `ImageDockApplication::fromConfig()`
- `ImageDockApplication::withStorage()`

The application constructor is private to prevent the public application signature from exposing the internal Core
implementation.

## Backward Compatibility

Architecture classifications establish the foundation for the public API compatibility policy.

Starting with the stable 1.0.0 release, documented public API symbols and extension contracts are intended to follow
Semantic Versioning compatibility guarantees.

Internal implementation details are excluded from these guarantees.

Before the stable release, public contracts may still evolve as the architecture is stabilized.

Consumers should depend exclusively on documented public APIs and supported extension points.

## Architecture Enforcement

Classification attributes are inspected through static source analysis.

The architecture validation tools enforce classification requirements, public API boundaries, and external dependency
restrictions.

See [Architecture Validation](validation.md) for available rules, validation commands, and analysis limitations.

## Security Considerations

Architecture classification is not a security sandbox.

PHP attributes do not prevent arbitrary PHP code from accessing internal classes or interacting directly with the
filesystem.

Static architecture validation helps prevent unsupported dependencies during development and continuous integration.

Runtime security, filesystem permissions, process isolation, and trusted extension implementations remain separate
concerns.
