<?php

declare(strict_types=1);

namespace ImageDock\Tools\Architecture\Signature;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use PhpParser\NodeVisitorAbstract;

/**
 * Collects type references exposed through public and protected signatures.
 *
 * Private members and method implementations are excluded.
 */
final class PublicSignatureCollector extends NodeVisitorAbstract
{
    /**
     * @var array<string, list<string>>
     */
    private array $references = [];

    /**
     * @var array<string, string>
     */
    private array $currentReferences = [];

    /**
     * Collects signature references from named class-like declarations.
     */
    public function leaveNode(Node $node): null
    {
        if (!$node instanceof ClassLike || $node->name === null) {
            return null;
        }

        $name = $node->namespacedName?->toString()
            ?? $node->name->toString();

        $this->currentReferences = [];

        $this->collectInheritance($node);

        foreach ($node->stmts as $statement) {
            if ($statement instanceof ClassMethod) {
                $this->collectMethod($statement);
            }

            if ($statement instanceof Property && !$statement->isPrivate()) {
                $this->collectType($statement->type);
            }

            if ($statement instanceof ClassConst && !$statement->isPrivate()) {
                $this->collectType($statement->type);
            }
        }

        $this->references[$name] = array_values(
            $this->currentReferences,
        );

        return null;
    }

    /**
     * Returns the collected references indexed by symbol name.
     *
     * @return array<string, list<string>>
     */
    public function getReferences(): array
    {
        return $this->references;
    }

    /**
     * Collects parent classes and implemented or extended interfaces.
     */
    private function collectInheritance(ClassLike $node): void
    {
        if ($node instanceof Class_) {
            $this->collectType($node->extends);
        }

        if ($node instanceof Class_ || $node instanceof Enum_) {
            foreach ($node->implements as $interface) {
                $this->collectType($interface);
            }
        }

        if ($node instanceof Interface_) {
            foreach ($node->extends as $interface) {
                $this->collectType($interface);
            }
        }
    }

    /**
     * Collects parameter and return types from non-private methods.
     */
    private function collectMethod(ClassMethod $method): void
    {
        if ($method->isPrivate()) {
            return;
        }

        foreach ($method->params as $parameter) {
            $this->collectType($parameter->type);
        }

        $this->collectType($method->returnType);
    }

    /**
     * Collects resolved class-like names from native PHP types.
     *
     * Nullable, union and intersection types are processed recursively.
     */
    private function collectType(
        Identifier|Name|ComplexType|null $type,
    ): void {
        if ($type instanceof FullyQualified) {
            $name = $type->toString();

            $this->currentReferences[strtolower($name)] ??= $name;

            return;
        }

        if ($type instanceof NullableType) {
            $this->collectType($type->type);

            return;
        }

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            foreach ($type->types as $nestedType) {
                $this->collectType($nestedType);
            }
        }
    }
}
