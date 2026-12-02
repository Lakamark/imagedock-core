<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Discovery;

use ImageDock\Tools\Exceptions\Architecture\InvalidSearchDirectoryException;
use Symfony\Component\Finder\Finder;

final class PhpFileFinder
{
    /**
     * Recursively finds PHP files in lexicographical order.
     *
     * @param string $directory Directory to search.
     *
     * @return list<string> Absolute paths to the discovered PHP files.
     *
     * @throws InvalidSearchDirectoryException If the search directory is invalid.
     */
    public function find(string $directory): array
    {
        $resolvedDirectory = realpath($directory);

        if ($resolvedDirectory === false) {
            throw new InvalidSearchDirectoryException(
                'The search directory could not be resolved.'
            );
        }

        if (!is_dir($resolvedDirectory)) {
            throw new InvalidSearchDirectoryException(
                'The search path must be a directory.'
            );
        }

        $finder = new Finder();

        $finder
            ->files()
            ->in($resolvedDirectory)
            ->name('*.php')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $files = [];

        foreach ($finder as $file) {
            $files[] = $this->normalizePath($file->getPathname());
        }

        sort($files, SORT_STRING);

        return $files;
    }

    /**
     * Normalizes directory separators without altering valid filenames.
     *
     * @param string $path Path to normalize.
     *
     * @return string The normalized path.
     */
    private function normalizePath(string $path): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return str_replace('\\', '/', $path);
        }

        return $path;
    }
}
