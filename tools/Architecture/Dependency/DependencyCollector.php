<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Dependency;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UnionType;
use PhpParser\NodeVisitorAbstract;

/**
 * Collects import declarations and resolved class references from a PHP AST.
 *
 * Imports and references are collected separately in discovery order.
 * Duplicate entries are preserved for subsequent processing by the scanner.
 */
final class DependencyCollector extends NodeVisitorAbstract
{
    /**
     * @var list<string>
     */
    private array $imports = [];

    /**
     * @var list<string>
     */
    private array $references = [];

    /**
     * Collects class dependencies from the visited node.
     *
     * @param Node $node The current AST node.
     */
    public function enterNode(Node $node): null
    {
        if ($node instanceof Use_ || $node instanceof GroupUse) {
            $this->collectImports($node);
        }

        if (
            $node instanceof ClassConstFetch
            || $node instanceof New_
            || $node instanceof StaticCall
            || $node instanceof StaticPropertyFetch
            || $node instanceof Instanceof_
        ) {
            $this->collectClassReference($node->class);
        }

        if (
            $node instanceof Param
            || $node instanceof Property
            || $node instanceof ClassConst
        ) {
            $this->collectType($node->type);
        }

        if ($node instanceof FunctionLike) {
            $this->collectType($node->getReturnType());
        }

        if ($node instanceof Catch_) {
            $this->collectTypes($node->types);
        }

        if ($node instanceof Class_) {
            $this->collectType($node->extends);
        }

        if ($node instanceof Class_ || $node instanceof Enum_) {
            $this->collectTypes($node->implements);
        }

        if ($node instanceof Interface_) {
            $this->collectTypes($node->extends);
        }

        if ($node instanceof TraitUse) {
            $this->collectTypes($node->traits);
        }

        if ($node instanceof Attribute) {
            $this->collectClassReference($node->name);
        }

        return null;
    }

    /**
     * Collects individual and grouped class or namespace imports.
     *
     * Function and constant imports are excluded.
     *
     * @param Use_|GroupUse $node The import declaration.
     */
    private function collectImports(Use_|GroupUse $node): void
    {
        $prefix = $node instanceof GroupUse
            ? $node->prefix->toString() . '\\'
            : '';

        foreach ($node->uses as $use) {
            $type = $node->type | $use->type;

            if ($type !== Use_::TYPE_NORMAL) {
                continue;
            }

            $this->imports[] = $prefix . $use->name->toString();
        }
    }

    /**
     * Collects a fully qualified class reference.
     *
     * Dynamic and unresolved class references are ignored.
     *
     * @param Node $class The class reference.
     */
    private function collectClassReference(Node $class): void
    {
        if ($class instanceof FullyQualified) {
            $this->references[] = $class->toString();
        }
    }

    /**
     * Collects class dependencies from a type declaration.
     *
     * Supports simple, nullable, union, intersection and DNF types.
     *
     * @param Identifier|Name|ComplexType|null $type The declared type.
     */
    private function collectType(
        Identifier|Name|ComplexType|null $type,
    ): void {
        if ($type instanceof NullableType) {
            $this->collectType($type->type);

            return;
        }

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            $this->collectTypes($type->types);

            return;
        }

        if ($type instanceof FullyQualified) {
            $this->collectClassReference($type);
        }
    }

    /**
     * Collects class dependencies from a collection of type declarations.
     *
     * @param array<Identifier|Name|ComplexType> $types The declared types.
     */
    private function collectTypes(array $types): void
    {
        foreach ($types as $type) {
            $this->collectType($type);
        }
    }

    /**
     * Returns the collected import declarations.
     *
     * @return list<string> The collected imports.
     */
    public function getImports(): array
    {
        return $this->imports;
    }

    /**
     * Returns the collected class references.
     *
     * @return list<string> The collected references.
     */
    public function getReferences(): array
    {
        return $this->references;
    }
}
