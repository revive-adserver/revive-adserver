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
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Namespace_;
use Rector\Rector\AbstractRector;

/**
 * Moves the calls a SimpleTest file made when it was loaded into the
 * setUpBeforeClass() method of its test class, after the parent call: PHPUnit
 * loads every test file before setting up the environment of any of them.
 */
final class SetUpBeforeClassRector extends AbstractRector
{
    /** The static calls to move, as class => method */
    private const CALLS = [
        'Language_Loader' => 'load',
    ];

    public function getNodeTypes(): array
    {
        return [Namespace_::class];
    }

    /**
     * @param Namespace_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $class = null;
        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof Class_ && $stmt->extends instanceof Name && $this->isName($stmt->extends, \RV\Tests\TestCase::class)) {
                $class = $stmt;
            }
        }
        if (!$class instanceof Class_) {
            return null;
        }

        $aMoved = [];
        foreach ($node->stmts as $position => $stmt) {
            if ($this->isMovedCall($stmt)) {
                $aMoved[] = $stmt;
                unset($node->stmts[$position]);
            }
        }
        if ($aMoved === []) {
            return null;
        }
        $node->stmts = array_values($node->stmts);

        $method = $class->getMethod('setUpBeforeClass') ?? $class->getMethod('setupbeforeclass');
        if (!$method instanceof ClassMethod) {
            $method = new ClassMethod('setUpBeforeClass', [
                'flags' => Modifiers::PUBLIC | Modifiers::STATIC,
                'returnType' => new Identifier('void'),
                'stmts' => [new Expression(new StaticCall(new Name('parent'), 'setUpBeforeClass'))],
            ]);
            array_unshift($class->stmts, $method);
        }

        // After the parent call, which sets up the environment
        $after = 0;
        foreach ((array) $method->stmts as $position => $stmt) {
            if ($stmt instanceof Expression && $stmt->expr instanceof StaticCall && $stmt->expr->class instanceof Name
                && $stmt->expr->class->toLowerString() === 'parent' && $this->isName($stmt->expr->name, 'setUpBeforeClass')) {
                $after = $position + 1;
            }
        }
        array_splice($method->stmts, $after, 0, $aMoved);

        return $node;
    }

    private function isMovedCall(Stmt $stmt): bool
    {
        if (!$stmt instanceof Expression || !$stmt->expr instanceof StaticCall
            || !$stmt->expr->class instanceof Name || !$stmt->expr->name instanceof Identifier) {
            return false;
        }
        foreach (self::CALLS as $className => $methodName) {
            if ($this->isName($stmt->expr->class, $className) && $this->isName($stmt->expr->name, $methodName)) {
                return true;
            }
        }

        return false;
    }
}
