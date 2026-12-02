<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Symbol;

use ImageDock\Tools\Architecture\Attribute\PhpAttributeScanner;
use ImageDock\Tools\Architecture\Discovery\PhpFileFinder;
use ImageDock\Tools\Architecture\Signature\PhpPublicSignatureScanner;
use ImageDock\Tools\Exceptions\Architecture\DuplicateSymbolException;
use ImageDock\Tools\Exceptions\Architecture\InvalidSearchDirectoryException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;

/**
 * Builds an index of named PHP declarations discovered in a directory.
 *
 * Coordinates source file discovery, attribute scanning and symbol
 * registration without executing or modifying source files.
 */
final readonly class PhpSymbolIndexer
{
    public function __construct(
        private PhpFileFinder $finder = new PhpFileFinder(),
        private PhpAttributeScanner $scanner = new PhpAttributeScanner(),
        private PhpPublicSignatureScanner $signatureScanner = new PhpPublicSignatureScanner(),
    ) {
    }

    /**
     * Indexes named PHP declarations found recursively in a directory.
     *
     * Each invocation creates an independent symbol index containing
     * declaration names, source file paths and resolved attributes.
     *
     * @param string $directory The directory containing PHP source files.
     *
     * @return PhpSymbolIndex The index of discovered PHP symbols.
     *
     * @throws InvalidSearchDirectoryException If the directory is invalid.
     * @throws SourceFileReadException If a source file cannot be read.
     * @throws SourceFileParseException If a source file cannot be parsed.
     * @throws DuplicateSymbolException If a duplicate symbol is discovered.
     */
    public function index(string $directory): PhpSymbolIndex
    {
        $index = new PhpSymbolIndex();

        foreach ($this->finder->find($directory) as $path) {
            $attributes = $this->scanner->scan($path);
            $signatures = $this->signatureScanner->scan($path);

            $references = $signatures->getReferences();

            foreach ($attributes->getDeclarations() as $name => $declaredAttributes) {
                $index->add(new PhpSymbol(
                    name: $name,
                    path: $path,
                    attributes: $declaredAttributes,
                    publicSignatureReferences: $references[$name] ?? [],
                ));
            }
        }

        return $index;
    }
}
