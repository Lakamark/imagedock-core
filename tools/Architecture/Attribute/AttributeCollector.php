<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Attribute;

use ImageDock\Tools\Exceptions\Architecture\DuplicateSymbolException;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeVisitorAbstract;

/**
 * Collects named PHP declarations and their resolved attributes
 * from an abstract syntax tree.
 *
 * Anonymous classes and member-level attributes are ignored.
 */
final class AttributeCollector extends NodeVisitorAbstract
{
    /**
     * @var array<string, list<string>>
     */
    private array $declarations = [];

    /**
     * @var array<string, string>
     */
    private array $registeredNames = [];

    public function __construct(
        private readonly string $path,
    ) {
    }

    /**
     * Collects named declarations and their resolved attributes.
     *
     * @throws DuplicateSymbolException If a declaration is already registered.
     */
    public function enterNode(Node $node): null
    {
        if (!$node instanceof ClassLike || $node->name === null) {
            return null;
        }

        $name = $node->namespacedName?->toString()
            ?? $node->name->toString();

        $key = strtolower($name);

        if (isset($this->registeredNames[$key])) {
            throw new DuplicateSymbolException(
                sprintf(
                    'Duplicate PHP symbol "%s" in "%s". Already declared as "%s".',
                    $name,
                    $this->path,
                    $this->registeredNames[$key],
                ),
            );
        }

        $attributes = [];

        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $attributes[] = $attribute->name->toString();
            }
        }

        $this->registeredNames[$key] = $name;
        $this->declarations[$name] = $attributes;

        return null;
    }

    /**
     * Returns the collected declarations and their attributes
     * in discovery order.
     *
     * @return array<string, list<string>>
     */
    public function getDeclarations(): array
    {
        return $this->declarations;
    }
}
