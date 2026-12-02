<?php

declare(strict_types=1);

use ImageDock\Tools\Architecture\Discovery\PhpDependencyScanner;
use ImageDock\Tools\Architecture\Discovery\PhpFileFinder;
use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndexer;
use ImageDock\Tools\Architecture\Validation\ExternalDependencyValidator;
use ImageDock\Tools\Architecture\Validation\Rules\ConflictingAttributesRule;
use ImageDock\Tools\Architecture\Validation\Rules\ExtensionPointVisibilityRule;
use ImageDock\Tools\Architecture\Validation\Rules\ExternalDependencyBoundaryRule;
use ImageDock\Tools\Architecture\Validation\Rules\PublicApiBoundaryRule;
use ImageDock\Tools\Architecture\Validation\Rules\RequiredClassificationRule;
use ImageDock\Tools\Architecture\Validation\ArchitectureValidator;

require dirname(__DIR__) . '/vendor/autoload.php';

$arguments = array_slice($argv ?? [], 1);

if ($arguments === []) {
    fwrite(
        STDERR,
        "Usage: php tools/validate-external-architecture.php <path> [<path> ...]\n",
    );

    exit(2);
}

try {
    $finder = new PhpFileFinder();
    $paths = [];

    foreach ($arguments as $argument) {
        $resolvedPath = realpath($argument);

        if ($resolvedPath === false) {
            throw new RuntimeException(
                sprintf('Could not resolve source path "%s".', $argument),
            );
        }

        if (is_dir($resolvedPath)) {
            foreach ($finder->find($resolvedPath) as $path) {
                $paths[] = $path;
            }

            continue;
        }

        if (!is_file($resolvedPath)) {
            throw new RuntimeException(
                sprintf('Invalid source path "%s".', $argument),
            );
        }

        $paths[] = DIRECTORY_SEPARATOR === '\\'
            ? str_replace('\\', '/', $resolvedPath)
            : $resolvedPath;
    }

    $paths = array_values(array_unique($paths));

    sort($paths, SORT_STRING);

    if ($paths === []) {
        throw new RuntimeException('No external source files were found.');
    }

    $indexer = new PhpSymbolIndexer();
    $index = $indexer->index(dirname(__DIR__) . '/src');

    $coreValidator = new ArchitectureValidator(
        new RequiredClassificationRule(),
        new ConflictingAttributesRule(),
        new ExtensionPointVisibilityRule(),
        new PublicApiBoundaryRule(),
    );

    if (!$coreValidator->validate($index)->isValid()) {
        throw new RuntimeException(
            'The Core architecture must be valid before validating external dependencies.',
        );
    }

    $validator = new ExternalDependencyValidator(
        new PhpDependencyScanner(),
        new ExternalDependencyBoundaryRule(),
    );

    $result = $validator->validate($index, $paths);
} catch (Throwable $exception) {
    fwrite(
        STDERR,
        sprintf("[ERROR] %s\n", $exception->getMessage()),
    );

    exit(2);
}

echo "ImageDock external architecture validation\n\n";

printf("Core symbols: %d\n", count($index->all()));
printf("External files: %d\n", count($paths));
printf("Violations: %d\n\n", count($result->getViolations()));

foreach ($result->getViolations() as $violation) {
    printf("[ERROR] %s\n", $violation->getRule());
    printf("Symbol: %s\n", $violation->getSymbol());
    printf("File: %s\n", $violation->getPath());
    printf("Message: %s\n\n", $violation->getMessage());
}

if (!$result->isValid()) {
    echo "External architecture validation failed.\n";

    exit(1);
}

echo "External architecture validation passed.\n";

exit(0);
