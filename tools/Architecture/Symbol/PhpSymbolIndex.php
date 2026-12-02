<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Symbol;

use ImageDock\Tools\Exceptions\Architecture\DuplicateSymbolException;

/**
 * Maintains an index of discovered PHP symbols.
 *
 * Provides case-insensitive symbol lookup while preserving
 * original symbol metadata and registration order.
 */
final class PhpSymbolIndex
{
    /**
     * @var array<string, PhpSymbol>
     */
    private array $symbols = [];

    /**
     * Registers a PHP symbol in the index.
     *
     * Symbol names are compared case-insensitively.
     * Previously registered symbols are preserved when a duplicate is detected.
     *
     * @param PhpSymbol $symbol The symbol to register.
     *
     * @throws DuplicateSymbolException If the symbol is already registered.
     */
    public function add(PhpSymbol $symbol): void
    {
        $key = $this->normalizeName($symbol->getName());

        if (isset($this->symbols[$key])) {
            $existing = $this->symbols[$key];

            throw new DuplicateSymbolException(
                sprintf(
                    'Duplicate PHP symbol "%s" in "%s". Already registered in "%s".',
                    $symbol->getName(),
                    $symbol->getPath(),
                    $existing->getPath(),
                ),
            );
        }

        $this->symbols[$key] = $symbol;
    }

    /**
     * Determines whether a symbol is registered.
     *
     * @param string $name The fully qualified symbol name.
     */
    public function has(string $name): bool
    {
        return isset($this->symbols[$this->normalizeName($name)]);
    }

    /**
     * Retrieves a registered symbol by its fully qualified name.
     *
     * @param string $name The fully qualified symbol name.
     *
     * @return PhpSymbol|null The registered symbol, or null if not found.
     */
    public function get(string $name): ?PhpSymbol
    {
        return $this->symbols[$this->normalizeName($name)] ?? null;
    }

    /**
     * Returns all registered symbols in registration order.
     *
     * @return list<PhpSymbol>
     */
    public function all(): array
    {
        return array_values($this->symbols);
    }

    /**
     * Normalizes a symbol name for case-insensitive indexing.
     *
     * @param string $name The fully qualified symbol name.
     */
    private function normalizeName(string $name): string
    {
        return strtolower($name);
    }
}
