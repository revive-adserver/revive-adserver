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

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeVisitor;
use Rector\Rector\AbstractRector;

/**
 * Turns a SimpleTest UnitTestCase class into a RV\Tests\TestCase one:
 * - the parent class changes;
 * and, in it as in the test classes extending one of its subclasses, such as
 * a helper base class moved along (any class named *Test or *TestCase):
 * - setUp() and tearDown() become protected, with a void return type, and
 *   their spelling and that of the parent calls is normalised;
 * - setUpBeforeClass() and tearDownAfterClass() call their parent, first and
 *   last respectively, as RV\Tests\TestCase sets up the test environment there;
 * - test methods get a void return type when they return nothing.
 */
final class UnitTestCaseToTestCaseRector extends AbstractRector
{
    private const FIXTURE_METHODS = [
        'setup' => 'setUp',
        'teardown' => 'tearDown',
    ];

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        if (!$node->extends instanceof Name) {
            return null;
        }
        if (strcasecmp(ltrim($node->extends->toString(), '\\'), 'UnitTestCase') === 0) {
            $node->extends = new FullyQualified(\RV\Tests\TestCase::class);
        } elseif (!$node->name instanceof Identifier || !preg_match('/Test(Case)?$/', $node->name->toString())) {
            return null;
        }

        foreach ($node->getMethods() as $method) {
            $name = strtolower($method->name->toString());
            if (isset(self::FIXTURE_METHODS[$name])) {
                $method->name = new Identifier(self::FIXTURE_METHODS[$name]);
                $method->flags = ($method->flags & ~Modifiers::VISIBILITY_MASK) | Modifiers::PROTECTED;
                $method->returnType = new Identifier('void');
                $this->normaliseParentCalls($method);
            } elseif ($name === 'setupbeforeclass' || $name === 'teardownafterclass') {
                $this->addParentCall($method, $name === 'setupbeforeclass' ? 'setUpBeforeClass' : 'tearDownAfterClass');
            } elseif (str_starts_with($name, 'test') && $method->returnType === null && !$this->returnsValue($method)) {
                $method->returnType = new Identifier('void');
            }
        }

        return $node;
    }

    /**
     * Adds the parent call to a class fixture method that lacks it: first for
     * setUpBeforeClass(), last for tearDownAfterClass().
     */
    private function addParentCall(ClassMethod $method, string $name): void
    {
        $hasParentCall = false;
        $this->traverseNodesWithCallable((array) $method->stmts, function (Node $node) use ($name, &$hasParentCall): ?int {
            if ($node instanceof StaticCall && $node->class instanceof Name && $node->class->toString() === 'parent'
                && $node->name instanceof Identifier && strcasecmp($node->name->toString(), $name) === 0) {
                $hasParentCall = true;

                return NodeVisitor::STOP_TRAVERSAL;
            }

            return null;
        });
        if ($hasParentCall) {
            return;
        }
        $call = new Expression(new StaticCall(new Name('parent'), $name));
        if ($name === 'setUpBeforeClass') {
            array_unshift($method->stmts, $call);
        } else {
            $method->stmts[] = $call;
        }
    }

    private function normaliseParentCalls(ClassMethod $method): void
    {
        $this->traverseNodesWithCallable((array) $method->stmts, function (Node $node): ?Node {
            if ($node instanceof StaticCall && $node->class instanceof Name && $node->class->toString() === 'parent' && $node->name instanceof Identifier) {
                $name = strtolower($node->name->toString());
                if (isset(self::FIXTURE_METHODS[$name])) {
                    $node->name = new Identifier(self::FIXTURE_METHODS[$name]);
                }
            }

            return null;
        });
    }

    private function returnsValue(ClassMethod $method): bool
    {
        $returnsValue = false;
        $this->traverseNodesWithCallable((array) $method->stmts, function (Node $node) use (&$returnsValue): ?int {
            if ($node instanceof Node\FunctionLike) {
                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }
            if ($node instanceof Return_ && $node->expr instanceof \PhpParser\Node\Expr) {
                $returnsValue = true;
            }

            return null;
        });

        return $returnsValue;
    }
}
