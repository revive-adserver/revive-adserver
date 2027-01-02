<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Tests\Tools\SimpleTest\Rector;

use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeVisitor;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;

/**
 * Puts a moved test file in its PSR-4 namespace under
 * RV\Tests, as given by its path in the tests directory.
 *
 * Class names become fully qualified with what they resolved to before the
 * move, except the helper classes moved along with the test: a class of that
 * name in the same directory is in the new namespace. Function and constant
 * names are left alone, as PHP falls back to the global ones.
 */
final class NamespaceFromPathRector extends AbstractRector
{
    private const SKIP = 'rv_simpletest_skip_name';

    public function getNodeTypes(): array
    {
        return [FileNode::class];
    }

    /**
     * @param FileNode $node
     */
    public function refactor(Node $node): ?Node
    {
        $filePath = str_replace('\\', '/', $this->getFile()->getFilePath());
        if (!preg_match('#/tests/((?:Unit|Integration)(?:/[A-Za-z_][A-Za-z0-9_]*)*)/[A-Za-z_][A-Za-z0-9_]*\.php$#', $filePath, $m)) {
            return null;
        }
        $directory = dirname($filePath);
        $namespaceName = 'RV\\Tests\\' . str_replace('/', '\\', $m[1]);

        // A test that already has a namespace only needs it renamed
        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof Namespace_) {
                if ($stmt->name?->toString() === $namespaceName) {
                    return null;
                }
                $stmt->name = new Name($namespaceName);

                return $node;
            }
        }
        $this->traverseNodesWithCallable($node->stmts, function (Node $subNode) use ($directory, $namespaceName): int|Node|null {
            if ($subNode instanceof Use_ || $subNode instanceof GroupUse) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }
            if (($subNode instanceof FuncCall || $subNode instanceof ConstFetch) && $subNode->name instanceof Name) {
                $subNode->name->setAttribute(self::SKIP, true);

                return null;
            }
            if (!$subNode instanceof Name || $subNode->getAttribute(self::SKIP) || $subNode->isSpecialClassName()) {
                return null;
            }

            $resolvedName = $subNode instanceof FullyQualified ? $subNode : $subNode->getAttribute('resolvedName');
            $className = $resolvedName instanceof Name ? $resolvedName->toString() : $subNode->toString();
            $attributes = $subNode->getAttributes();
            unset($attributes['resolvedName'], $attributes['originalName']);

            if (!str_contains($className, '\\') && file_exists($directory . '/' . $className . '.php')) {
                return new FullyQualified($namespaceName . '\\' . $className, $attributes);
            }

            return $subNode instanceof FullyQualified ? null : new FullyQualified($className, $attributes);
        });

        // Use statements come first in the namespace, before the requires
        $uses = array_filter($node->stmts, fn ($stmt) => $stmt instanceof Use_ || $stmt instanceof GroupUse);
        $stmts = [...array_values($uses), ...array_values(array_diff_key($node->stmts, $uses))];
        $namespace = new Namespace_(new Name($namespaceName), $stmts);

        // Keep the licence header above the namespace declaration
        $firstStmt = $node->stmts[array_key_first($node->stmts)] ?? null;
        if ($firstStmt !== null && $firstStmt->getComments() !== []) {
            $namespace->setAttribute('comments', $firstStmt->getComments());
            $firstStmt->setAttribute('comments', []);
        }

        $node->stmts = [$namespace];

        return $node;
    }
}
