<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Attribute;

use ImageDock\Tools\Architecture\Parser\PhpSourceParser;
use ImageDock\Tools\Exceptions\Architecture\DuplicateSymbolException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;

/**
 * Scans PHP source files for named declarations and their attributes.
 *
 * Does not execute source code or interpret architectural rules.
 */
final readonly class PhpAttributeScanner
{
    public function __construct(
        private PhpSourceParser $parser = new PhpSourceParser(),
    ) {
    }

    /**
     * Scans a PHP source file for named declarations and their attributes.
     *
     * @param string $path The path to the PHP source file.
     *
     * @return AttributeScanResult The discovered declarations and attributes.
     *
     * @throws SourceFileReadException If the source file cannot be read.
     * @throws SourceFileParseException If the source file cannot be parsed.
     * @throws DuplicateSymbolException If a duplicate declaration is discovered.
     */
    public function scan(string $path): AttributeScanResult
    {
        $collector = new AttributeCollector($path);

        $this->parser->parse($path, $collector);

        return new AttributeScanResult(
            declarations: $collector->getDeclarations(),
        );
    }
}
