<?php

declare(strict_types=1);

use ImageDock\Tools\Architecture\Symbol\PhpSymbolIndexer;
use ImageDock\Tools\Architecture\Validation\ArchitectureValidator;
use ImageDock\Tools\Architecture\Validation\Rules\ConflictingAttributesRule;
use ImageDock\Tools\Architecture\Validation\Rules\ExtensionPointVisibilityRule;
use ImageDock\Tools\Architecture\Validation\Rules\PublicApiBoundaryRule;
use ImageDock\Tools\Architecture\Validation\Rules\RequiredClassificationRule;

require dirname(__DIR__) . '/vendor/autoload.php';

$indexer = new PhpSymbolIndexer();

$index = $indexer->index(dirname(__DIR__) . '/src');

$validator = new ArchitectureValidator(
    new RequiredClassificationRule(),
    new ConflictingAttributesRule(),
    new ExtensionPointVisibilityRule(),
    new PublicApiBoundaryRule(),
);

$result = $validator->validate($index);

echo 'ImageDock Architecture Validation' . PHP_EOL;
echo str_repeat('=', 40) . PHP_EOL;
echo PHP_EOL;

printf(
    'Symbols analysed: %d%s',
    count($index->all()),
    PHP_EOL,
);

printf(
    'Violations: %d%s',
    count($result->getViolations()),
    PHP_EOL,
);

echo PHP_EOL;

foreach ($result->getViolations() as $violation) {
    printf(
        '[ERROR] %s%s',
        $violation->getRule(),
        PHP_EOL,
    );

    printf(
        '  Symbol: %s%s',
        $violation->getSymbol(),
        PHP_EOL,
    );

    printf(
        '  File: %s%s',
        $violation->getPath(),
        PHP_EOL,
    );

    printf(
        '  Message: %s%s%s',
        $violation->getMessage(),
        PHP_EOL,
        PHP_EOL,
    );
}

if (!$result->isValid()) {
    echo 'Architecture validation failed.' . PHP_EOL;

    exit(1);
}

echo 'Architecture validation passed.' . PHP_EOL;

exit(0);
