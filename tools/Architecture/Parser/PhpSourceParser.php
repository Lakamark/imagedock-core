<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Parser;

use ImageDock\Tools\Exceptions\Architecture\SourceFileParseException;
use ImageDock\Tools\Exceptions\Architecture\SourceFileReadException;
use PhpParser\Error;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * Parses PHP source files and traverses their abstract syntax trees.
 *
 * Resolves names before passing nodes to the supplied visitors,
 * without executing or modifying the source files.
 */
final class PhpSourceParser
{
    /**
     * Parses a PHP source file and traverses its resolved AST.
     *
     * @param string $path The path to the PHP source file.
     * @param NodeVisitor ...$visitors The visitors used to inspect the AST.
     *
     * @throws SourceFileReadException If the source file cannot be read.
     * @throws SourceFileParseException If the source file cannot be parsed
     *                                  or its names cannot be resolved.
     */
    public function parse(string $path, NodeVisitor ...$visitors): void
    {
        if (!is_file($path)) {
            throw new SourceFileReadException(
                "Could not read the PHP source file: $path",
            );
        }

        $source = @file_get_contents($path);

        if ($source === false) {
            throw new SourceFileReadException(
                "Could not read the PHP source file: $path",
            );
        }

        $parser = new ParserFactory()->createForNewestSupportedVersion();

        try {
            $ast = $parser->parse($source) ?? [];

            $traverser = new NodeTraverser(
                new NameResolver(),
                ...$visitors,
            );

            $traverser->traverse($ast);
        } catch (Error $exception) {
            throw new SourceFileParseException(
                "Could not parse the PHP source file: $path",
                previous: $exception,
            );
        }
    }
}
