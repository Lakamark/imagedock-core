<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Signature;

use ImageDock\Tools\Architecture\Parser\PhpSourceParser;
use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;

/**
 * Scans PHP source files for public signature references without
 * loading or executing the declared symbols.
 */
final readonly class PhpPublicSignatureScanner
{
    public function __construct(
        private PhpSourceParser $parser = new PhpSourceParser(),
    ) {
    }

    /**
     * Scans the public and protected signatures of a PHP source file.
     *
     * @param string $path The PHP source file path.
     *
     * @throws SourceFileReadException If the source file cannot be read.
     * @throws SourceFileParseException If the source file cannot be parsed.
     */
    public function scan(string $path): PublicSignatureScanResult
    {
        $collector = new PublicSignatureCollector();

        $this->parser->parse($path, $collector);

        return new PublicSignatureScanResult(
            $collector->getReferences(),
        );
    }
}
