# ADR-001 — ImageDock Architecture, Integration Boundaries and Security Governance

**Status:** Accepted
**Target:** ImageDock Core 1.0.0
**Date:** 2026-11-30

## 1. Context

ImageDock is an ecosystem built around a shared internal Core.

The ecosystem defines three supported integration paths:

- ImageDock CLI.
- ImageDock API.
- Direct PHP application integration.

All supported integration paths use `ImageDockApplication` as the public application entry point.

ImageDock Core centralizes image-processing operations, storage orchestration, supported configuration, extension
contracts, and fundamental security mechanisms.

The objective is to preserve a coherent architecture while allowing controlled extensibility without transferring
ownership of fundamental security mechanisms to third-party extensions.

The architecture distinguishes between:

- Supported public APIs.
- Supported extension contracts.
- Internal implementation details.
- Integration-specific responsibilities.
- Runtime security boundaries.

The Core and application layers are distributed together as a single Composer package.

## 2. Architectural Principles

1. Core remains independent of CLI, API, and application frameworks.
2. Core centralizes image-processing operations and fundamental security controls.
3. All supported integrations access image operations through `ImageDockApplication`.
4. Public APIs and extension contracts are explicitly classified and documented.
5. Internal implementation details are not supported public extension points.
6. Supported extension configuration must not allow mandatory Core security controls to be disabled or replaced.
7. Security responsibilities must be addressed at every relevant access boundary.
8. The architecture must support Windows and Linux.
9. Changes must be incremental and test-driven.
10. Architectural boundaries must be validated through static source analysis.
11. Abstractions must be introduced only when justified by concrete requirements.
12. Standalone third-party components may be used without introducing a dependency on a complete application framework.

## 3. Component Responsibilities

### ImageDock Core

The Core layer is responsible for:

- Original image management.
- Variant generation and retrieval.
- Storage orchestration.
- Engine and generator contracts.
- Fundamental security mechanisms.
- Internal operation orchestration.
- Supported extension contracts.

The `ImageDockCore` class is an internal operation coordinator.

It delegates original and variant operations to focused internal components.

Core does not depend on CLI, API, or framework-specific implementations.

Standalone libraries may be used when they provide justified functionality without coupling Core to a complete
application framework.

### ImageDockApplication

`ImageDockApplication` is the supported public application entry point.

It is responsible for:

- Application configuration.
- Storage initialization.
- Built-in engine resolution.
- Generator registration and resolution.
- Exposing supported image operations.
- Coordinating access to the internal Core.

Applications are initialized through the supported factory methods:

- `ImageDockApplication::fromConfig()`
- `ImageDockApplication::withStorage()`

The application constructor is private.

External consumers must not directly instantiate or depend on `ImageDockCore`.

The introduction of another application facade requires demonstrated architectural justification.

### ImageDock CLI

ImageDock CLI is responsible for:

- Command registration and execution.
- Project environment detection.
- Configuration discovery.
- Generator management.
- Command validation and output.
- CLI-specific authorization and execution boundaries.
- Consumer-side development tooling.

CLI must use the supported application API and documented extension contracts.

CLI must not depend on internal Core symbols.

### ImageDock API

The planned ImageDock API is responsible for:

- HTTP request handling.
- Authentication.
- Authorization.
- Request validation.
- Response formatting.
- API-specific security boundaries.

The API must delegate supported image operations to `ImageDockApplication`.

HTTP-specific concerns must remain outside Core.

### Application Integrations

Framework-specific integrations must remain separate from Core.

Laravel, Symfony, and custom PHP integrations must use documented public APIs and extension contracts.

Framework-specific configuration, dependency injection, and lifecycle management remain the responsibility of the
corresponding integration.

## 4. Integration Levels

### Level 1 — Standard Integration

The recommended and officially supported integration path.

Developers use:

- `ImageDockApplication`.
- Documented public APIs.
- Supported configuration options.
- Official application operations.
- Documented storage and engine contracts.

Compatibility and support guarantees apply according to the published versioning policy.

### Level 2 — Controlled Extensions

Developers may implement officially documented extension contracts.

The currently supported extension points are:

- `ImageEngineInterface`.
- `StorageInterface`.
- `StorageListingInterface`.
- `VariantGeneratorInterface`.
- `FileNamerInterface`.

Extensions must respect their documented behavioral requirements, security constraints, and compatibility expectations.

Supported configuration must not provide a mechanism for disabling mandatory Core security controls.

Custom implementations remain responsible for fulfilling their contracts.

The ability to implement a public interface does not automatically establish trust in the supplied implementation.

### Level 3 — Custom Internal Integration

Developers may modify or replace internal components at their own responsibility.

Such integrations are outside the standard support boundary.

Internal symbols remain technically accessible through PHP.

Compatibility, security, and maintenance guarantees do not automatically apply to custom internal integrations.

The project's open-source license permits modification and redistribution according to its terms. Architectural support
restrictions do not restrict the rights granted by that license.

### Architectural Classification

Core symbols are classified using PHP attributes:

| Attribute        | Responsibility                              |
|------------------|---------------------------------------------|
| `Internal`       | Identifies internal implementation details. |
| `PublicApi`      | Identifies supported public symbols.        |
| `ExtensionPoint` | Identifies supported extension contracts.   |

Every discovered Core symbol must declare either `Internal` or `PublicApi`.

These classifications are mutually exclusive.

An extension point must also declare `PublicApi`.

See [Architecture Classification](../classification.md) for the complete classification policy.

## 5. Security Governance

### 5.1 Fundamental Security Ownership

Fundamental security mechanisms in official ImageDock releases remain under the responsibility of Core maintainers.

Supported extension configuration must not allow mandatory Core security enforcement to be disabled or replaced.

Changes to fundamental security mechanisms must receive explicit architectural and regression reviews.

This governance policy applies to official ImageDock development and releases. It does not prevent third parties from
modifying their own copies or forks of the software.

### 5.2 Security Boundaries

Security controls must be addressed independently at the relevant boundaries:

- CLI access.
- HTTP API access.
- Application integration.
- Filesystem operations.
- Storage operations.
- Extension execution.

Each integration remains responsible for its own access-specific security requirements.

Core security controls do not replace authentication, authorization, operating-system permissions, or deployment
security.

### 5.3 Least Privilege

Each component should receive only the capabilities required for its operations.

Reading a project does not automatically authorize modifying it.

Detecting a framework does not automatically authorize executing its commands.

Communicating with Core does not automatically grant unrestricted filesystem access.

Least privilege must be considered when designing public contracts, configuration mechanisms, and deployment
environments.

### 5.4 Extension Trust and Isolation

Third-party extensions are not trusted automatically.

An extension executing within the same PHP process may have access to the capabilities and operating-system permissions
of that process.

PHP interfaces, classification attributes, and static architecture validation do not provide runtime isolation.

Extensions requiring stronger isolation may need to execute through separate processes with restricted operating-system
permissions.

Such isolation mechanisms are not currently provided by the architecture validation infrastructure.

### 5.5 Supply-Chain Security

The project should establish:

- Controlled release procedures.
- Reproducible development and CI dependency installation.
- Dependency vulnerability monitoring.
- Distribution integrity verification.
- CI security checks.
- Release provenance.
- Vulnerability response procedures.
- A process for identifying and responding to compromised releases.

Composer lock files support reproducible development and CI installations.

The Core repository's lock file does not automatically control dependency versions installed by downstream consumers.

Supply-chain security procedures must be documented and reviewed before the stable release.

### 5.6 Security Limitations

ImageDock must document the limitations of its security mechanisms.

Portable PHP filesystem checks cannot guarantee complete protection against all concurrent filesystem modifications.

Stronger platform-specific mechanisms may be required.

Static architecture validation does not prevent arbitrary PHP code from accessing internal classes, modifying files, or
bypassing application-level restrictions.

Custom storage adapters and other extensions must be trusted to respect their documented contracts unless stronger
isolation or enforcement mechanisms are provided.

Architecture validation must not be presented as a runtime security sandbox.

## 6. Compatibility and Support Policy

Official compatibility guarantees apply to documented public APIs and supported extension contracts.

Internal implementation details may evolve without being treated as supported extension points.

Custom internal integrations remain the responsibility of their authors.

The stable 1.0.0 release is intended to establish a Semantic Versioning compatibility policy for documented public
contracts.

Before the stable release, public contracts may evolve as architectural, functional, and security requirements are
stabilized.

Breaking changes must be explicitly documented.

Security-related changes must receive explicit architectural and regression reviews.

Development tooling is not automatically part of the supported runtime API.

## 7. Dependency Direction

```mermaid
flowchart TD
    subgraph Consumers["External Consumers"]
        CLI[ImageDock CLI]
        API[ImageDock API]
        PHP[PHP Application Integrations]
    end

    subgraph Public["Supported Public API"]
        Application[ImageDockApplication]
        Contracts[Public Extension Contracts]
    end

    subgraph Internal["Internal Implementation"]
        Core[ImageDockCore]
        Originals[OriginalOperations]
        Variants[VariantOperations]
    end

    CLI --> Application
    API --> Application
    PHP --> Application
    Application --> Core
    Application --> Contracts
    Core --> Originals
    Core --> Variants
    Originals --> Contracts
    Variants --> Contracts
    Variants --> Originals
```

The diagram represents the intended dependency direction, including planned integrations.

Core must never depend on CLI, API, or framework-specific integration packages.

CLI and API must not depend on each other.

External consumers may use documented public APIs and implement supported extension contracts.

External consumers must not directly depend on internal Core symbols.

Public API signatures must not expose internal Core symbols.

### Architecture Validation

Architectural boundaries are validated through static source analysis.

The internal architecture validator enforces:

- Required symbol classification.
- Mutually exclusive internal and public classifications.
- Public visibility of extension points.
- Public API signature boundaries.

The external architecture validator detects imports and supported references to internal Core symbols in consumer source
files.

Internal validation is included in `composer check`.

External validation is executed separately against explicitly selected consumer source paths.

Architecture validation is a development and continuous integration mechanism. It does not provide runtime access
control.

See [Architecture Validation](../validation.md) for rules, commands, exit codes, and analysis limitations.

## 8. Migration Strategy

No immediate rewrite is authorized.

Implementation must remain incremental and test-driven.

The implementation sequence is:

1. Stabilize the existing Core operations.
2. Clarify `ImageDockCore` and `ImageDockApplication` responsibilities.
3. Classify public APIs, extension contracts, and internal symbols.
4. Implement internal and external architecture validation.
5. Integrate CLI through the supported application API.
6. Consolidate architecture and migration documentation.
7. Establish automated cross-project architecture validation.
8. Finalize filesystem security boundaries.
9. Stabilize the supported extension contracts.
10. Design API integration.
11. Define framework integration packages where justified.
12. Establish compatibility, release, and supply-chain security policies.
13. Validate the complete Core architecture before the stable 1.0.0 release.

API and framework integration development must not force premature architectural changes to Core.

### Application Constructor Migration

The `ImageDockApplication` constructor is private.

Direct construction using an internal `ImageDockCore` instance is no longer supported.

Consumers must migrate to one of the supported application factory methods:

- `ImageDockApplication::fromConfig()`
- `ImageDockApplication::withStorage()`

This change establishes the application boundary and removes the internal Core type from the public constructor
signature.

## 9. Acceptance Criteria

### Architectural Foundations

- [x] Core remains independent of CLI and API.
- [x] `ImageDockApplication` is the supported application entry point.
- [x] `ImageDockCore` is classified as internal.
- [x] Public APIs and internal symbols are explicitly classified.
- [x] Supported extension points are explicitly classified.
- [x] Internal architecture validation is implemented.
- [x] External architecture validation is implemented.
- [x] Internal validation is integrated into `composer check`.
- [x] Architecture validation tests pass on Windows and Linux through WSL.
- [x] ImageDock CLI has passed external architecture validation against the analyzed Core source.
- [x] Custom internal integration has explicit support limitations.

### Stable Release Requirements

- [ ] Complete architecture and migration documentation review.
- [ ] Automated cross-project architecture validation.
- [ ] Final review of public APIs and extension contracts.
- [ ] Mandatory security enforcement reviewed against supported extension configuration.
- [ ] Filesystem security boundaries and recovery mechanisms reviewed.
- [ ] Filesystem regression coverage reviewed on Windows and Linux.
- [ ] Stable compatibility and versioning policy established.
- [ ] Supply-chain security procedures documented.
- [ ] Stable release procedures established.
- [ ] Final architecture, security, and regression review completed.

Acceptance of this architectural decision does not imply that all stable release requirements have been completed.

## 10. Final Architectural Principle

ImageDock provides a controlled and extensible ecosystem.

Developers receive documented integration capabilities without automatically receiving control over fundamental security
mechanisms.

Freedom of extension does not remove the responsibility to respect documented architectural and security contracts.

Architectural classification and static validation protect the supported integration model during development.

Runtime security requires separate enforcement mechanisms appropriate to the execution and deployment environment.

The priority is a stable, maintainable, extensible, and secure ImageDock Core 1.0.0.

## 11. Implementation Status

| Architectural mechanism                       | Status                                |
|-----------------------------------------------|---------------------------------------|
| Public application facade                     | Implemented                           |
| Internal Core operation coordinator           | Implemented                           |
| Classification attributes                     | Implemented                           |
| Classified extension contracts                | Implemented                           |
| Internal architecture validation              | Implemented                           |
| External architecture validation              | Implemented                           |
| Internal validation through `composer check`  | Implemented                           |
| Windows and WSL architecture regression tests | Validated                             |
| CLI external dependency validation            | Validated against the analyzed source |
| Automated cross-project validation            | Planned                               |
| Complete filesystem security hardening        | In progress                           |
| Extension process isolation                   | Not implemented                       |
| REST API integration                          | Planned                               |
| Framework-specific integration packages       | Future consideration                  |
| Stable compatibility policy                   | Planned                               |
| Supply-chain security procedures              | Planned                               |

## Related Documentation

- [Core Architecture](../core.md)
- [Architecture Classification](../classification.md)
- [Architecture Validation](../validation.md)
- [Local Storage Architecture](../local-storage.md)
- [ImageDock Application](../../application/README.md)

---

[Back to documentation](../../README.md)
