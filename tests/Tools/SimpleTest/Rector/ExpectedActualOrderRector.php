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
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Puts the expected value first in the PHPUnit comparison assertions, where
 * the SimpleTest tests mostly had it second.
 *
 * Each of the two values is told apart by its form or by the name of the
 * variable it comes from:
 * - expected: a literal or a constant, or a variable named like $expected,
 *   $aExpected, $aExpRow, $correct, $aOriginal, $aCampaignExpected...;
 * - actual: a variable named like $result, $aResult, $aResRow, $actual,
 *   $aReturn, $ret, $aRow, $aRec...;
 * - anything else is unknown.
 *
 * The values are swapped when an actual one comes first, or an expected one
 * comes second, and the other value does not say otherwise. Swapped values
 * never qualify again, so running the rule twice changes nothing.
 */
final class ExpectedActualOrderRector extends AbstractRector
{
    private const METHODS = [
        'assertequals', 'assertnotequals', 'assertsame', 'assertnotsame',
        'assertequalswithdelta', 'assertnotequalswithdelta',
        'assertequalscanonicalizing', 'assertnotequalscanonicalizing',
    ];

    private const EXPECTED = 0;
    private const UNKNOWN = 1;
    private const ACTUAL = 2;

    private const EXPECTED_WORDS = ['exp', 'expect', 'expected', 'correct', 'orig', 'original', 'want', 'wanted'];
    private const ACTUAL_WORDS = ['res', 'result', 'results', 'actual', 'ret', 'retval', 'return', 'returned', 'got', 'output', 'row', 'rows', 'rec', 'record'];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Puts the expected value first in the comparison assertions', []);
    }

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    /**
     * @param MethodCall $node
     */
    public function refactor(Node $node): ?Node
    {
        if (!$node->var instanceof Variable || $node->var->name !== 'this'
            || !$node->name instanceof Identifier || !in_array(strtolower($node->name->toString()), self::METHODS, true)
            || $node->isFirstClassCallable()) {
            return null;
        }
        $aArgs = $node->getArgs();
        if (count($aArgs) < 2 || $aArgs[0]->name !== null || $aArgs[1]->name !== null) {
            return null;
        }

        // Expected first: (E, U), (E, A), (U, A) are fine, as are equal kinds
        if ($this->kind($aArgs[0]->value) <= $this->kind($aArgs[1]->value)) {
            return null;
        }

        [$node->args[0], $node->args[1]] = [$node->args[1], $node->args[0]];

        return $node;
    }

    private function kind(Expr $expr): int
    {
        if ($this->isLiteral($expr)) {
            return self::EXPECTED;
        }
        $name = $this->rootName($expr);
        if ($name === null) {
            return self::UNKNOWN;
        }
        if ($this->isNamed($name, self::EXPECTED_WORDS, 'Expected')) {
            return self::EXPECTED;
        }
        if ($this->isNamed($name, self::ACTUAL_WORDS, 'Result|Actual')) {
            return self::ACTUAL;
        }

        return self::UNKNOWN;
    }

    /**
     * Whether a variable name starts with one of the words, optionally after
     * an a or o type prefix ($result, $aResult, $aResRow), or contains the
     * given capitalised words anywhere ($aCampaignResult).
     *
     * @param list<string> $aWords
     */
    private function isNamed(string $name, array $aWords, string $anywhere): bool
    {
        $words = implode('|', $aWords);
        $prefixed = implode('|', array_map(ucfirst(...), $aWords));

        return (bool) preg_match("/^(?:(?:{$words})|[ao](?:{$prefixed}))(?:[A-Z0-9_]|$)|{$anywhere}/", $name);
    }

    private function isLiteral(Expr $expr): bool
    {
        if ($expr instanceof UnaryMinus) {
            return $this->isLiteral($expr->expr);
        }
        if ($expr instanceof Array_) {
            foreach ($expr->items as $item) {
                if ($item === null || !$this->isLiteral($item->value) || ($item->key !== null && !$this->isLiteral($item->key))) {
                    return false;
                }
            }

            return true;
        }

        return $expr instanceof Scalar || $expr instanceof ConstFetch || $expr instanceof ClassConstFetch;
    }

    /**
     * The name of the variable a value is read from: $aRow['id'] and $aRow->id
     * come from $aRow, $this->aResult from aResult.
     */
    private function rootName(Expr $expr): ?string
    {
        while ($expr instanceof ArrayDimFetch || ($expr instanceof PropertyFetch && !$this->isThis($expr->var))) {
            $expr = $expr->var;
        }
        if ($expr instanceof PropertyFetch && $expr->name instanceof Identifier) {
            return $expr->name->toString();
        }
        if ($expr instanceof Variable && is_string($expr->name) && $expr->name !== 'this') {
            return $expr->name;
        }

        return null;
    }

    private function isThis(Expr $expr): bool
    {
        return $expr instanceof Variable && $expr->name === 'this';
    }
}
