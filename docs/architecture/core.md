# Core Architecture

ImageDock Core uses composition to organize image operations into focused components while maintaining a unified
application API and explicit architectural boundaries.

The architecture separates the supported public API, extension contracts, and internal implementation details.

## Component Structure

```mermaid
flowchart TD
    subgraph Consumers["External Consumers"]
        CLI[ImageDock CLI]
        API[REST API]
        Client[PHP Client]
    end

    subgraph Public["Public API"]
        Application[ImageDockApplication]
        Storage[StorageInterface]
        Generator[VariantGeneratorInterface]
    end

    subgraph Internal["Internal Implementation"]
        Core[ImageDockCore]
        Originals[OriginalOperations]
        Variants[VariantOperations]
    end

    CLI --> Application
    API --> Application
    Client --> Application
    Application --> Core
    Application --> Generator
    Core --> Originals
    Core --> Variants
    Variants --> Originals
    Originals --> Storage
    Variants --> Storage
    Variants --> Generator
```

The diagram illustrates the application boundary and operation delegation. It does not represent every public symbol or
supported extension contract.

The REST API represents a planned integration.

## Responsibilities

| Component                   | Classification              | Responsibility                                                                                                       |
|-----------------------------|-----------------------------|----------------------------------------------------------------------------------------------------------------------|
| `ImageDockApplication`      | Public API                  | Provides the application entry point, configuration-oriented initialization, and named variant generator resolution. |
| `ImageDockCore`             | Internal                    | Coordinates Core operations and delegates requests to internal operation components.                                 |
| `OriginalOperations`        | Internal                    | Validates, stores, retrieves, and deletes original images through the storage adapter.                               |
| `VariantOperations`         | Internal                    | Retrieves, generates, stores, and deletes image variants.                                                            |
| `StorageInterface`          | Public API, Extension Point | Defines the image persistence and deletion contracts.                                                                |
| `VariantGeneratorInterface` | Public API, Extension Point | Defines the variant generation contract.                                                                             |

## Design Principles

- Prefer composition to inheritance.
- Group related operations by responsibility.
- Expose image operations through the application API.
- Maintain explicit boundaries between public and internal components.
- Keep storage-specific behavior inside storage adapters.
- Keep image transformation logic inside variant generators.
- Keep deletion independent of variant generation.
- Preserve strict parameter and return types.
- Preserve meaningful exception information.
- Introduce abstractions only when justified by concrete requirements.
- Preserve supported public behavior during internal refactoring.
- Validate architectural boundaries through static source analysis.

## Public API and Internal Components

ImageDock Core uses classification attributes to identify supported public symbols, extension contracts, and internal
implementation details.

The available classification attributes are:

- `PublicApi`
- `Internal`
- `ExtensionPoint`

### Application API

`ImageDockApplication` provides the supported application entry point for configured image operations.

External consumers, including the CLI, future REST API, and PHP integrations, should perform image operations through
this application API.

Applications are initialized through the supported factory methods:

- `ImageDockApplication::fromConfig()`
- `ImageDockApplication::withStorage()`

The application constructor is private.

External consumers must not directly instantiate `ImageDockCore` or pass an internal Core instance to the application.

See [ImageDock Application](../application/README.md)
