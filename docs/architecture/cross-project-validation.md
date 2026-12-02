# Cross-Project Architecture Validation

## Purpose

Cross-project architecture validation ensures that external ImageDock consumers respect the supported public API and do
not introduce unsupported dependencies on internal Core symbols.

The architecture validation rules are maintained centrally within ImageDock Core.

Consumer projects must not duplicate these rules.

## Responsibilities

| Project                | Responsibility                                                                               |
|------------------------|----------------------------------------------------------------------------------------------|
| ImageDock Core         | Maintains symbol classifications, architecture rules, scanners, and validation entry points. |
| ImageDock CLI          | Validates its dependencies against the targeted Core architecture.                           |
| ImageDock API          | Will validate its dependencies against the targeted Core architecture.                       |
| Framework integrations | Validate their dependencies against supported public APIs and extension contracts.           |

## Version Alignment

External architecture validation must use a Core source revision corresponding to the Core version targeted by the
consumer.

Validating against an unrelated Core revision may produce misleading results when classifications or public contracts
change.

Consumer CI workflows should resolve the installed Core version or source reference from their Composer dependency
metadata.

The corresponding Core revision should then be checked out in a separate development directory.

Validation against the latest Core development branch may be useful as an additional compatibility check, but must not
replace validation against the consumer's targeted version.

## Development Dependencies

The architecture validation infrastructure belongs to the Core development environment.

It relies on development dependencies and development autoloading.

Consumer runtime installations must not be required to include:

- PHP source analysis dependencies.
- Core architecture validation tools.
- Core testing dependencies.
- Core development autoload configuration.

A dedicated Core development checkout provides the required validation environment without introducing these
dependencies into the consumer runtime package.

## Local Development

When ImageDock Core and ImageDock CLI are located in adjacent development directories, install the Core development
dependencies:

```bash
cd image-dock-core
composer install
```

Validate the CLI source code and executable entry point:

```bash
php tools/validate-external-architecture.php ../image-dock-cli/src ../image-dock-cli/bin/imagedock
```

The Core architecture is validated before external dependencies are analyzed.

Additional consumer source directories may be provided when required.

Consumer tests may also be included when they are expected to respect the supported public API.

## Continuous Integration Strategy

A consumer CI workflow should:

1. Check out the consumer repository.
2. Configure the supported PHP environment.
3. Install consumer dependencies.
4. Resolve the targeted Core source revision.
5. Check out the corresponding Core revision separately.
6. Install Core development dependencies.
7. Execute external architecture validation against consumer source paths.
8. Fail the workflow if architecture validation returns a non-zero exit code.

Consumer functional tests, coding standard checks, and static analysis remain independent verification requirements.

Architecture validation complements these checks rather than replacing them.

## Source Selection

Consumer workflows should explicitly select the source paths belonging to the consumer project.

For ImageDock CLI, the initial validation scope includes:

- `src/`
- `bin/imagedock`

Additional directories may be included as the project evolves.

Third-party dependencies, generated artifacts, and unrelated files should not be included unless their analysis is
explicitly required.

Executable PHP files without a `.php` extension must be provided explicitly.

## Repository Access

When Core or consumer repositories are private, CI workflows require authorized repository access.

Credentials must follow least-privilege principles.

Repository credentials must not be embedded in source code, configuration examples, or validation reports.

## Failure Policy

| Exit code | CI outcome                                                             |
|-----------|------------------------------------------------------------------------|
| `0`       | Architecture validation passed.                                        |
| `1`       | Architecture violations detected.                                      |
| `2`       | Invalid validation environment, source selection, or analysis failure. |

Any non-zero exit code must fail the architecture validation step.

An unavailable validator or an invalid Core checkout must not be treated as successful validation.

## Platform Compatibility

The architecture validation tools support development on Windows and Linux.

Core architecture regression tests should continue to cover both platforms.

Consumer CI workflows should select platforms according to their supported execution environments.

## Implementation Status

The internal and external architecture validation entry points are implemented.

External validation has been successfully executed against ImageDock CLI source code.

Automated cross-project CI integration remains planned.

The distribution of architecture validation tooling as an independent package is not currently required.

A separate tooling package may be considered if future requirements justify its maintenance and distribution costs.

## Limitations

Cross-project architecture validation performs static source analysis.

It does not guarantee complete dependency detection, runtime isolation, or extension security.

The accuracy of validation depends on the selected Core revision, analyzed source paths, and supported scanner
capabilities.

See [Architecture Validation](validation.md) for the current analysis limitations.

## Related Documentation

- [Core Architecture](core.md)
- [Architecture Classification](classification.md)
- [Architecture Validation](validation.md)
- [ADR-001 — ImageDock Architecture](decisions/ADR-001-image-dock-architecture.md)

---

[Back to documentation](../README.md)
