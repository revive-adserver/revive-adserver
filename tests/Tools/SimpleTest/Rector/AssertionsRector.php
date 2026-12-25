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
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Cast\Bool_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use Rector\Rector\AbstractRector;

/**
 * Converts the SimpleTest assertions to their PHPUnit equivalents, keeping
 * their meaning:
 * - assertTrue()/assertFalse() accept any truthy/falsy value in SimpleTest,
 *   so non-boolean values are cast to bool;
 * - assertIdentical() compares objects by value in SimpleTest, so it becomes
 *   assertEquals() when both sides can be objects, assertSame() otherwise.
 *   A value of unknown type can be one: check those assertEquals() by hand;
 * - assertIsA() checks either a type or a class name.
 * - SimpleTest assertions return whether they passed: the statements of an
 *   "if ($this->assert...())" now follow the assertion, as PHPUnit ones
 *   return nothing and fail the test anyway.
 *
 * The SimpleTest argument order (actual first, usually) is kept: FlipAssertRector
 * and ExpectedActualOrderRector swap it afterwards when the expected value is
 * recognisable.
 */
final class AssertionsRector extends AbstractRector
{
    private const RENAMES = [
        'assertequal' => 'assertEquals',
        'assertnotequal' => 'assertNotEquals',
        'assertreference' => 'assertSame',
        'assertpattern' => 'assertMatchesRegularExpression',
        'assertwantedpattern' => 'assertMatchesRegularExpression',
        'assertnopattern' => 'assertDoesNotMatchRegularExpression',
        'assertnounwantedpattern' => 'assertDoesNotMatchRegularExpression',
        'assertwithinmargin' => 'assertEqualsWithDelta',
    ];

    private const TYPE_ASSERTIONS = [
        'array' => 'Array',
        'string' => 'String',
        'integer' => 'Int',
        'int' => 'Int',
        'boolean' => 'Bool',
        'bool' => 'Bool',
        'float' => 'Float',
        'double' => 'Float',
        'object' => 'Object',
        'resource' => 'Resource',
        'numeric' => 'Numeric',
        'callable' => 'Callable',
        'iterable' => 'Iterable',
        'scalar' => 'Scalar',
    ];

    public function getNodeTypes(): array
    {
        return [MethodCall::class, If_::class];
    }

    /**
     * @param MethodCall $node
     */
    public function refactor(Node $node): Node|array|null
    {
        if ($node instanceof If_) {
            return $this->refactorIfAssertion($node);
        }
        if (!$node->var instanceof Variable || !$this->isName($node->var, 'this') || !$node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return null;
        }

        $method = strtolower($node->name->toString());
        $args = $node->getArgs();

        if (isset(self::RENAMES[$method])) {
            return $this->rename($node, self::RENAMES[$method]);
        }

        return match ($method) {
            'asserttrue', 'assertfalse' => $this->refactorBoolean($node, $args),
            'assertidentical', 'assertnotidentical' => $this->refactorIdentical($node, $args, $method === 'assertnotidentical'),
            'assertisa', 'assertnota' => $this->refactorIsA($node, $args, $method === 'assertnota'),
            'pass' => new MethodCall($node->var, 'addToAssertionCount', [new Arg(new Int_(1))]),
            default => null,
        };
    }

    private function rename(MethodCall $node, string $name): MethodCall
    {
        $node->name = new Identifier($name);

        return $node;
    }

    /**
     * @param Arg[] $args
     */
    /**
     * SimpleTest assertions return whether they passed, PHPUnit ones return
     * nothing: "if ($this->assertX(...)) { ... }" never ran its statements.
     * The assertion fails the test anyway, so they now run after it.
     *
     * @return Node[]|null
     */
    private function refactorIfAssertion(If_ $node): ?array
    {
        $cond = $node->cond;
        if ($node->elseifs !== [] || $node->else instanceof \PhpParser\Node\Stmt\Else_
            || !$cond instanceof MethodCall || !$cond->var instanceof Variable || !$this->isName($cond->var, 'this')
            || !$cond->name instanceof Identifier || !str_starts_with($cond->name->toLowerString(), 'assert')) {
            return null;
        }

        return [new Expression($cond, $node->getAttributes()), ...$node->stmts];
    }

    private function refactorBoolean(MethodCall $node, array $args): ?MethodCall
    {
        if (!isset($args[0]) || $this->getType($args[0]->value)->isBoolean()->yes()) {
            return null;
        }
        $args[0]->value = new Bool_($args[0]->value);

        return $node;
    }

    /**
     * @param Arg[] $args
     */
    private function refactorIdentical(MethodCall $node, array $args, bool $not): MethodCall
    {
        $byValue = isset($args[0], $args[1]) && $this->canBeObject($args[0]->value) && $this->canBeObject($args[1]->value);
        $name = $byValue ? 'assertEquals' : 'assertSame';

        return $this->rename($node, $not ? str_replace('assert', 'assertNot', $name) : $name);
    }

    /**
     * @param Arg[] $args
     */
    private function refactorIsA(MethodCall $node, array $args, bool $not): ?MethodCall
    {
        if (!isset($args[0], $args[1])) {
            return null;
        }
        [$subject, $type] = [$args[0], $args[1]];
        $message = array_slice($args, 2);

        if ($type->value instanceof String_) {
            $typeName = strtolower($type->value->value);
            if (isset(self::TYPE_ASSERTIONS[$typeName])) {
                $node->name = new Identifier(($not ? 'assertIsNot' : 'assertIs') . self::TYPE_ASSERTIONS[$typeName]);
                $node->args = [$subject, ...$message];

                return $node;
            }
            $type = new Arg(new ClassConstFetch(new FullyQualified(ltrim($type->value->value, '\\')), 'class'));
        }

        $node->name = new Identifier($not ? 'assertNotInstanceOf' : 'assertInstanceOf');
        $node->args = [$type, $subject, ...$message];

        return $node;
    }

    private function canBeObject(Expr $expr): bool
    {
        return !$this->getType($expr)->isObject()->no();
    }
}
