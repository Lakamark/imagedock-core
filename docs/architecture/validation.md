# Architecture Validation

ImageDock Core provides static architecture validation tools to enforce architectural classifications, protect public
API boundaries, and prevent unsupported dependencies from external consumers.

These tools operate on PHP source code without executing the analyzed files.

## Overview

Architecture validation is divided into two complementary mechanisms:

- **Internal architecture validation:** validates the structure and public API boundaries of ImageDock Core.
- **External architecture validation:** validates dependencies from external projects against the classified symbols of
  ImageDock Core.

Both mechanisms share the same symbol index and validation result infrastructure.

See [Architecture Classification](classification.md) for details about classification attributes and supported extension
points.

## Requirements

The architecture validation tools require:

- A development checkout of ImageDock Core.
- A supported PHP version.
- Composer development dependencies installed.

Install the dependencies from the Core project directory:

```bash
composer install
```

The architecture tools are development utilities and are not part of the supported runtime API.

## Internal Architecture Validation

Run the internal architecture validator from the Core project directory:

```bash
composer architecture
```

Alternatively, execute the validation entry point directly:

```bash
php tools/validate-architecture.php
```

The internal validator discovers PHP source files in the Core `src` directory, builds a symbol index, and executes the
registered architecture rules.

Internal architecture validation is also included in the complete development verification command:

```bash
composer check
```

This command runs the automated tests, coding standard checks, static analysis, and internal architecture validation.

## Architecture Rules

### Required Classification

Rule identifier: `classification.required`

Every discovered Core symbol must declare either `Internal` or `PublicApi`.

Invalid example:

```php
final class UnclassifiedService
{
}
```

Valid example:

```php
#[Internal]
final class InternalService
{
}
```

### Conflicting Attributes

Rule identifier: `classification.conflict`

A symbol must not declare both `Internal` and `PublicApi`.

Invalid example:

```php
#[Internal]
#[PublicApi]
final class ConflictingService
{
}
```

The classification must clearly identify whether the symbol belongs to the supported public API or the internal
implementation.

### Extension Point Visibility

Rule identifier: `classification.extension_visibility`

A symbol classified as `ExtensionPoint` must also declare `PublicApi`.

Invalid example:

```php
#[ExtensionPoint]
interface CustomServiceInterface
{
}
```

Valid example:

```php
#[PublicApi]
#[ExtensionPoint]
interface CustomServiceInterface
{
}
```

### Public API Boundary

Rule identifier: `boundary.public_api`

A symbol classified as `PublicApi` must not expose internal Core symbols through its analyzed public or protected
signatures.

Invalid example:

```php
#[Internal]
final class InternalService
{
}

#[PublicApi]
final class PublicService
{
    public function __construct(
        private InternalService $service,
    ) {
    }
}
```

Although the promoted property is private, the public constructor exposes the internal type to external consumers.

The rule examines supported native PHP signature references, including:

- Parent classes.
- Implemented and extended interfaces.
- Public and protected method parameter types.
- Public and protected method return types.
- Public and protected property types.
- Public and protected typed class constants.
- Nullable, union, and intersection types.

Private method signatures are excluded from this rule.

Internal implementation dependencies are permitted when they are not exposed through the analyzed public API signatures.

### External Dependency Boundary

Rule identifier: `boundary.external_dependency`

External consumers must not import or directly reference symbols classified as `Internal`.

Invalid example:

```php
use ImageDock\Core\ImageDockCore;
```

Valid example:

```php
use ImageDock\Core\Application\ImageDockApplication;
```

The rule checks both imported symbols and detected class references.

An unused import of an internal symbol is also considered a violation.

Repeated references to the same internal symbol produce at most one violation per analyzed source file. Symbol matching
is case-insensitive.

References to symbols outside the Core symbol index are not rejected by this rule.

## External Architecture Validation

The external architecture validator analyzes consumer source files against the architecture of the current ImageDock
Core checkout.

Run the validator from the Core project directory:

```bash
php tools/validate-external-architecture.php <path> [<path> ...]
```

The validator accepts:

- Directories containing PHP source files.
- Individual PHP source files.
- Explicitly provided PHP source files without a filename extension.

Directories are searched recursively for PHP files with the `.php` extension.

Explicitly provided files do not require a `.php` extension.

Source paths are resolved, deduplicated, and sorted before validation.

The Core architecture must pass internal validation before external dependency validation can proceed.

### Validating ImageDock CLI

When ImageDock Core and ImageDock CLI are located in adjacent development directories, run:

```bash
php tools/validate-external-architecture.php \
    ../image-dock-cli/src \
    ../image-dock-cli/bin/imagedock
```

On Windows PowerShell, the equivalent command is:

```powershell
php tools/validate-external-architecture.php ../image-dock-cli/src ../image-dock-cli/bin/imagedock
```

The executable entry point is explicitly provided because it does not have a `.php` extension.

Additional consumer directories, including tests, may be provided when their dependencies must also be validated.

### Validating Other Consumers

The same validator can analyze other projects that depend on ImageDock Core:

```bash
php tools/validate-external-architecture.php ../consumer-project/src
```

External consumers are not required to declare ImageDock classification attributes.

The validator checks their dependencies against the classified Core symbols.

## Validation Results

A successful external validation produces a report similar to the following:

```text
ImageDock external architecture validation

Core symbols: 44
External files: 41
Violations: 0

External architecture validation passed.
```

Symbol and file counts depend on the analyzed source code and may change as the projects evolve.

When a violation is detected, the report includes:

- The architecture rule identifier.
- The affected symbol.
- The source file path.
- A description of the violation.

Example:

```text
[ERROR] boundary.external_dependency
Symbol: ImageDock\Core\ImageDockCore
File: /project/consumer/src/Example.php
Message: External consumers must not depend on the internal symbol "ImageDock\Core\ImageDockCore".
```

For internal validation, the reported symbol identifies the Core declaration responsible for the violation.

For external validation, the reported symbol identifies the forbidden Core dependency, while the reported file
identifies the external source file.

## Exit Codes

### Internal Validator

| Exit code | Meaning                                |
|-----------|----------------------------------------|
| `0`       | Architecture validation passed.        |
| `1`       | Architecture violations were detected. |

Unexpected source discovery or parsing failures may terminate execution with a PHP error.

### External Validator

| Exit code | Meaning                                                                                     |
|-----------|---------------------------------------------------------------------------------------------|
| `0`       | Architecture validation passed.                                                             |
| `1`       | External architecture violations were detected.                                             |
| `2`       | Invalid arguments, invalid source paths, invalid Core architecture, or an analysis failure. |

External validation requires at least one discovered or explicitly provided source file.

An empty source selection is treated as an error rather than a successful validation.

## Validation Infrastructure

The architecture tools are located in the `tools/Architecture` directory.

| Component                      | Responsibility                                                |
|--------------------------------|---------------------------------------------------------------|
| `PhpFileFinder`                | Discovers PHP source files.                                   |
| `PhpSourceParser`              | Parses PHP source code and resolves names.                    |
| `PhpAttributeScanner`          | Discovers declarations and classification attributes.         |
| `PhpPublicSignatureScanner`    | Collects supported public and protected signature references. |
| `PhpDependencyScanner`         | Collects imports and supported class references.              |
| `PhpSymbolIndexer`             | Builds the classified Core symbol index.                      |
| `PhpSymbolIndex`               | Stores and resolves discovered symbols.                       |
| `ArchitectureValidator`        | Executes internal architecture rules.                         |
| `ExternalDependencyValidator`  | Scans external files and executes external dependency rules.  |
| `ArchitectureValidationResult` | Aggregates architecture violations.                           |
| `ArchitectureViolation`        | Describes an individual architecture violation.               |

The validation infrastructure uses PHP abstract syntax tree analysis rather than runtime reflection.

Analyzed classes do not need to be loaded or instantiated.

## Extending the Validation Infrastructure

Internal architecture rules implement `ArchitectureRuleInterface`.

External dependency rules implement `ExternalDependencyRuleInterface`.

The validators execute their registered rules and aggregate the resulting violations.

Rules should remain focused on individual architectural constraints and should not modify the analyzed source code.

The architecture tooling is an internal development facility. Its classes are not covered by the runtime public API
compatibility policy.

## Continuous Integration

Internal architecture validation is included in `composer check` and should be executed
