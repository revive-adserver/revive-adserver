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
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeVisitor;
use PhpParser\PrettyPrinter\Standard;
use Rector\Rector\AbstractRector;

/**
 * Converts the SimpleTest mocks of a test class to PHPUnit mocks:
 * - Mock::generate() and Mock::generatePartial() calls with a literal mock
 *   class name are dropped, and the "new" of the classes they generated becomes
 *   createMock() or createPartialMock(); a partial mock class name may also be
 *   assigned to a variable in the call, then used as "new $variable";
 * - the expectations and return values set on a mocked method become a single
 *   expects()->method()->with()->willReturn() chain, in place of the first of
 *   them, or an expectCalls() call when they are set call by call;
 * - tally() calls are dropped, as PHPUnit verifies mocks by itself.
 *
 * Anything else is left alone, to be converted by hand: generated classes
 * whose name is not a literal, setReturnValue() for given arguments, methods
 * configured more than once, unknown argument expectations.
 */
final class MocksRector extends AbstractRector
{
    private const CONFIG_METHODS = [
        'setreturnvalue', 'setreturnreference', 'setreturnvalueat', 'setreturnreferenceat',
        'expectonce', 'expectnever', 'expectcallcount', 'expectat', 'expectargumentsat',
    ];

    /** @var array<string, array{Expr, ?Expr}> Lowercase mock class name => [mocked class, partial methods] */
    private array $aMocks = [];

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $this->aMocks = [];
        $changed = false;

        // Drop the mock class generation calls we can resolve, and create the
        // mocks with PHPUnit instead. Mock class names held in variables are
        // resolved in order, within each method, as they are often reused.
        $this->traverseNodesWithCallable($node->stmts, function (Node $subNode) use (&$changed) {
            if (!$subNode instanceof Expression || !$subNode->expr instanceof StaticCall) {
                return null;
            }
            $mock = $this->parseGeneration($subNode->expr);
            if ($mock === null || str_starts_with($mock[0], '$')) {
                return null;
            }
            $this->aMocks[strtolower($mock[0])] = [$mock[1], $mock[2]];
            $changed = true;

            return NodeVisitor::REMOVE_NODE;
        });
        foreach ($node->getMethods() as $classMethod) {
            $aVariableMocks = [];
            $this->traverseNodesWithCallable($classMethod, function (Node $subNode) use (&$changed, &$aVariableMocks) {
                if ($subNode instanceof Expression && $subNode->expr instanceof StaticCall) {
                    $mock = $this->parseGeneration($subNode->expr);
                    if ($mock !== null && str_starts_with($mock[0], '$')) {
                        $aVariableMocks[$mock[0]] = [$mock[1], $mock[2]];
                        $changed = true;

                        return NodeVisitor::REMOVE_NODE;
                    }

                    return null;
                }
                if (!$subNode instanceof New_) {
                    return null;
                }
                if ($subNode->class instanceof Name) {
                    $mock = $this->aMocks[strtolower($subNode->class->getLast())] ?? null;
                } elseif ($subNode->class instanceof Variable && is_string($subNode->class->name)) {
                    $mock = $aVariableMocks['$' . $subNode->class->name] ?? null;
                } else {
                    $mock = null;
                }
                if ($mock === null) {
                    return null;
                }
                [$class, $methods] = $mock;
                $changed = true;

                return $methods === null
                    ? $this->nodeFactory->createMethodCall('this', 'createMock', [clone $class])
                    : $this->nodeFactory->createMethodCall('this', 'createPartialMock', [clone $class, clone $methods]);
            });
        }

        // Convert the expectations and return values, in every statement list
        $this->traverseNodesWithCallable($node->stmts, function (Node $subNode) use (&$changed) {
            if (property_exists($subNode, 'stmts') && is_array($subNode->stmts) && $subNode->stmts !== []) {
                $stmts = $this->convertStatements($subNode->stmts);
                if ($stmts !== null) {
                    $subNode->stmts = $stmts;
                    $changed = true;
                }
            }

            return null;
        });

        // Drop setUpBeforeClass() when nothing but the generation calls was in it
        foreach ($node->stmts as $key => $stmt) {
            if ($stmt instanceof ClassMethod && $this->isName($stmt, 'setUpBeforeClass') && $this->hasOnlyParentCall($stmt)) {
                unset($node->stmts[$key]);
                $node->stmts = array_values($node->stmts);
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    /**
     * @return array{string, Expr, ?Expr}|null The mock class name ("$var" when held in a
     *     variable), the mocked class and the partial mock methods, or null if not resolvable
     */
    /**
     * The fully qualified name of a class named in a string: a helper class
     * moved along with the test, in the same directory, is in its namespace
     * (as NamespaceFromPathRector resolves the class names in the code).
     */
    private function classNameNode(string $className): FullyQualified
    {
        $filePath = str_replace('\\', '/', $this->getFile()->getFilePath());
        if (!str_contains($className, '\\') && file_exists(dirname($filePath) . '/' . $className . '.php')
            && preg_match('#/tests/((?:Unit|Integration)/.+)/[^/]+\.php$#', $filePath, $m)) {
            return new FullyQualified('RV\\Tests\\' . str_replace('/', '\\', $m[1]) . '\\' . $className);
        }

        return new FullyQualified($className);
    }

    private function parseGeneration(StaticCall $call): ?array
    {
        if (!$call->class instanceof Name || strtolower($call->class->getLast()) !== 'mock' || !$call->name instanceof Identifier) {
            return null;
        }
        $method = $call->name->toLowerString();
        $args = $call->getArgs();
        if (!isset($args[0])) {
            return null;
        }
        // The mocked class, as a ::class constant when it is a literal
        $class = $args[0]->value instanceof String_
            ? new ClassConstFetch($this->classNameNode(ltrim($args[0]->value->value, '\\')), 'class')
            : $args[0]->value;

        if ($method === 'generate' && count($args) <= 2) {
            $mockClass = isset($args[1])
                ? $this->literal($args[1]->value)
                : ($args[0]->value instanceof String_ ? 'Mock' . $args[0]->value->value : null);

            return $mockClass === null ? null : [$mockClass, $class, null];
        }
        if ($method === 'generatepartial' && count($args) === 3 && $args[2]->value instanceof Array_) {
            // The mock class name may be assigned to a variable, then used as "new $var"
            $nameArg = $args[1]->value;
            $mockClass = $nameArg instanceof Expr\Assign && $nameArg->var instanceof Variable && is_string($nameArg->var->name)
                ? '$' . $nameArg->var->name
                : $this->literal($nameArg);

            return $mockClass === null ? null : [$mockClass, $class, $args[2]->value];
        }

        return null;
    }

    /**
     * @param Stmt[] $stmts
     * @return Stmt[]|null
     */
    private function convertStatements(array $stmts): ?array
    {
        $printer = new Standard();
        $aGroups = [];
        $changed = false;

        $aGenerations = [];
        // Bumped by every assignment: a group of calls spanning them may use values that change
        $epoch = 0;
        foreach ($stmts as $position => $stmt) {
            // Assigning a variable starts configuring a new mock
            if ($stmt instanceof Expression && $stmt->expr instanceof Expr\Assign) {
                $assigned = $printer->prettyPrintExpr($stmt->expr->var);
                $aGenerations[$assigned] = ($aGenerations[$assigned] ?? 0) + 1;
                ++$epoch;
                continue;
            }
            $call = $stmt instanceof Expression ? $stmt->expr : null;
            if (!$call instanceof MethodCall || !$call->name instanceof Identifier || $call->isFirstClassCallable()) {
                continue;
            }
            $method = $call->name->toLowerString();
            if ($method === 'tally' && $call->getArgs() === []) {
                unset($stmts[$position]);
                $changed = true;
                continue;
            }
            if (!in_array($method, self::CONFIG_METHODS, true)) {
                continue;
            }
            $args = $call->getArgs();
            $methodArg = in_array($method, ['setreturnvalueat', 'setreturnreferenceat', 'expectat', 'expectargumentsat'], true) ? 1 : 0;
            $mockedMethod = isset($args[$methodArg]) ? $this->literal($args[$methodArg]->value) : null;
            if ($mockedMethod === null) {
                continue;
            }
            $var = $printer->prettyPrintExpr($call->var);
            $key = $var . '#' . ($aGenerations[$var] ?? 0) . '->' . strtolower($mockedMethod);
            $aGroups[$key]['var'] ??= $call->var;
            $aGroups[$key]['method'] ??= $mockedMethod;
            $aGroups[$key]['calls'][$position] = [$method, $args];
            $aGroups[$key]['epochs'][$epoch] = true;
        }

        $aInserts = [];
        foreach ($aGroups as $aGroup) {
            if (count($aGroup['epochs']) > 1) {
                // The mock must not be used before its last expectation is set,
                // as the calls are only expected from there
                if ($this->isMockUsedAmong($stmts, $aGroup['var'], array_keys($aGroup['calls']), $printer)) {
                    continue;
                }
                // Keep each expectation where it was, so its arguments get the values they had there
                $aReplacements = $this->convertSpanningGroup($aGroup['var'], $aGroup['method'], $aGroup['calls']);
                if ($aReplacements === null) {
                    continue;
                }
                foreach ($aGroup['calls'] as $position => $call) {
                    unset($stmts[$position]);
                }
                foreach ($aReplacements as $position => $aReplacement) {
                    $aInserts[$position] = $aReplacement;
                }
                $changed = true;
                continue;
            }
            $replacement = $this->convertGroup($aGroup['var'], $aGroup['method'], $aGroup['calls']);
            if (!$replacement instanceof \PhpParser\Node\Expr) {
                continue;
            }
            $positions = array_keys($aGroup['calls']);
            $first = array_shift($positions);
            $stmts[$first] = new Expression($replacement, $stmts[$first]->getAttributes());
            foreach ($positions as $position) {
                unset($stmts[$position]);
            }
            $changed = true;
        }

        if (!$changed) {
            return null;
        }
        $aResult = [];
        $positions = array_unique(array_merge(array_keys($stmts), array_keys($aInserts)));
        sort($positions);
        foreach ($positions as $position) {
            foreach ($aInserts[$position] ?? [] as $insert) {
                $aResult[] = new Expression($insert);
            }
            if (isset($stmts[$position])) {
                $aResult[] = $stmts[$position];
            }
        }

        return $aResult;
    }

    /**
     * Whether the statements between the first and last of the given positions,
     * other than those, call a method of the mock or pass it on.
     *
     * @param array<int, Stmt> $stmts
     * @param list<int> $aPositions
     */
    private function isMockUsedAmong(array $stmts, Expr $var, array $aPositions, Standard $printer): bool
    {
        $mock = $printer->prettyPrintExpr($var);
        $first = min($aPositions);
        $last = max($aPositions);
        $used = false;
        foreach ($stmts as $position => $stmt) {
            if ($position <= $first || $position >= $last || in_array($position, $aPositions, true)) {
                continue;
            }
            $this->traverseNodesWithCallable($stmt, function (Node $node) use ($mock, $printer, &$used): ?int {
                if (($node instanceof MethodCall && $printer->prettyPrintExpr($node->var) === $mock)
                    || ($node instanceof Arg && $printer->prettyPrintExpr($node->value) === $mock)) {
                    $used = true;

                    return NodeVisitor::STOP_TRAVERSAL;
                }

                return null;
            });
            if ($used) {
                return true;
            }
        }

        return false;
    }

    /**
     * Converts call by call expectations set among other statements: each sets
     * its entry of an array where it was, and the last one passes it to expectCalls()
     *
     * @param array<int, array{string, Arg[]}> $aCalls
     * @return array<int, Expr[]>|null The expressions to put at each position
     */
    private function convertSpanningGroup(Expr $var, string $method, array $aCalls): ?array
    {
        $calls = new Variable('a' . ucfirst($method) . 'Calls');
        $aResult = [];
        $count = null;
        $maxIndex = -1;
        $first = array_key_first($aCalls);
        $aResult[$first][] = new Expr\Assign($calls, new Array_([]));

        foreach ($aCalls as $position => [$configMethod, $args]) {
            switch ($configMethod) {
                case 'expectcallcount':
                    if ($count !== null || count($args) !== 2 || !$args[1]->value instanceof Int_) {
                        return null;
                    }
                    $count = $args[1]->value->value;
                    break;

                case 'setreturnvalueat':
                case 'setreturnreferenceat':
                case 'expectat':
                case 'expectargumentsat':
                    if (count($args) !== 3 || !$args[0]->value instanceof Int_) {
                        return null;
                    }
                    $index = $args[0]->value->value;
                    $maxIndex = max($maxIndex, $index);
                    if (str_starts_with($configMethod, 'expect')) {
                        $aArgs = $this->convertArguments($args[2]->value);
                        if ($aArgs === null || ($aArgs !== [] && $aArgs[0]->unpack)) {
                            return null;
                        }
                        $value = new Array_(array_map(fn (Arg $arg) => new ArrayItem($arg->value), $aArgs));
                        $offset = 0;
                    } else {
                        $value = $args[2]->value;
                        $offset = 1;
                    }
                    $aResult[$position][] = new Expr\Assign(
                        new Expr\ArrayDimFetch(new Expr\ArrayDimFetch($calls, new Int_($index)), new Int_($offset)),
                        $value,
                    );
                    break;

                default:
                    return null;
            }
        }

        $total = $count ?? $maxIndex + 1;
        if ($total <= $maxIndex) {
            return null;
        }
        // Calls without expectations expect any arguments
        $aCallsArg = new Expr\BinaryOp\Plus(
            $calls,
            $this->nodeFactory->createFuncCall('array_fill', [new Int_(0), new Int_($total), new Array_([new ArrayItem($this->nodeFactory->createNull())])]),
        );
        $last = array_key_last($aCalls);
        $aResult[$last][] = $this->nodeFactory->createMethodCall('this', 'expectCalls', [$var, new String_($method), $aCallsArg]);

        return $aResult;
    }

    /**
     * @param array<int, array{string, Arg[]}> $aCalls
     */
    private function convertGroup(Expr $var, string $method, array $aCalls): ?Expr
    {
        $count = $return = $with = null;
        $aAtReturns = $aAtArgs = [];

        foreach ($aCalls as [$configMethod, $args]) {
            switch ($configMethod) {
                case 'expectonce':
                case 'expectnever':
                case 'expectcallcount':
                    if ($count !== null) {
                        return null;
                    }
                    if ($configMethod === 'expectcallcount') {
                        if (count($args) !== 2) {
                            return null;
                        }
                        $count = $args[1]->value;
                    } else {
                        $count = new Int_($configMethod === 'expectonce' ? 1 : 0);
                    }
                    if ($configMethod === 'expectonce' && isset($args[1])) {
                        $with = $this->convertArguments($args[1]->value);
                        if ($with === null) {
                            return null;
                        }
                    } elseif (count($args) > ($configMethod === 'expectcallcount' ? 2 : 1)) {
                        return null;
                    }
                    break;

                case 'setreturnvalue':
                case 'setreturnreference':
                    if ($return !== null || count($args) !== 2) {
                        return null;
                    }
                    $return = $args[1]->value;
                    break;

                case 'setreturnvalueat':
                case 'setreturnreferenceat':
                    if (count($args) !== 3 || !$args[0]->value instanceof Int_ || isset($aAtReturns[$args[0]->value->value])) {
                        return null;
                    }
                    $aAtReturns[$args[0]->value->value] = $args[2]->value;
                    break;

                case 'expectat':
                case 'expectargumentsat':
                    if (count($args) !== 3 || !$args[0]->value instanceof Int_ || isset($aAtArgs[$args[0]->value->value])) {
                        return null;
                    }
                    $aArgs = $this->convertArguments($args[2]->value);
                    if ($aArgs === null || ($aArgs !== [] && $aArgs[0]->unpack)) {
                        return null;
                    }
                    $aAtArgs[$args[0]->value->value] = $aArgs;
                    break;
            }
        }

        if ($aAtReturns === [] && $aAtArgs === []) {
            $chain = $var;
            if ($count !== null) {
                $chain = $this->nodeFactory->createMethodCall($chain, 'expects', [$this->createCountMatcher($count)]);
            }
            $chain = $this->nodeFactory->createMethodCall($chain, 'method', [new String_($method)]);
            if ($with !== null && $with !== []) {
                $chain = new MethodCall($chain, 'with', $with);
            }
            if ($return !== null) {
                $chain = $this->nodeFactory->createMethodCall($chain, 'willReturn', [$return]);
            }

            return $chain;
        }

        // Call by call settings: expect as many calls as set, or as expected
        $indexes = array_keys($aAtReturns + $aAtArgs);
        $total = max($indexes) + 1;
        if ($count !== null) {
            if (!$count instanceof Int_ || $count->value < $total || $with !== null) {
                return null;
            }
            $total = $count->value;
        } elseif ($aAtArgs === []) {
            // Only return values, without a call count: SimpleTest did not check how many
            // calls were made, but later calls would get the default value, if any
            if ($return !== null) {
                return null;
            }
            $aReturns = [];
            for ($i = 0; $i < $total; ++$i) {
                $aReturns[] = new Arg($aAtReturns[$i] ?? $this->nodeFactory->createNull());
            }

            return new MethodCall(
                $this->nodeFactory->createMethodCall($var, 'method', [new String_($method)]),
                'willReturnOnConsecutiveCalls',
                $aReturns,
            );
        }

        $aItems = [];
        for ($i = 0; $i < $total; ++$i) {
            $aArgs = isset($aAtArgs[$i])
                ? new Array_(array_map(fn (Arg $arg) => new ArrayItem($arg->value), $aAtArgs[$i]))
                : $this->nodeFactory->createNull();
            $value = $aAtReturns[$i] ?? $return;
            $aItems[] = new ArrayItem(new Array_(
                $value === null ? [new ArrayItem($aArgs)] : [new ArrayItem($aArgs), new ArrayItem($value)],
            ));
        }

        return $this->nodeFactory->createMethodCall('this', 'expectCalls', [$var, new String_($method), new Array_($aItems)]);
    }

    /**
     * @return Arg[]|null The arguments of with(), null when they cannot be converted
     */
    private function convertArguments(Expr $expected): ?array
    {
        if (!$expected instanceof Array_) {
            return [new Arg($expected, unpack: true)];
        }
        $aArgs = [];
        foreach ($expected->items as $item) {
            if ($item === null || $item->key !== null || $item->unpack) {
                return null;
            }
            $value = $item->value;
            if ($value instanceof New_ && $value->class instanceof Name && str_ends_with($value->class->getLast(), 'Expectation')) {
                $value = $this->convertExpectation($value);
                if (!$value instanceof \PhpParser\Node\Expr) {
                    return null;
                }
            }
            $aArgs[] = new Arg($value);
        }

        return $aArgs;
    }

    private function convertExpectation(New_ $expectation): ?Expr
    {
        $args = $expectation->getArgs();

        return match ($expectation->class->getLast()) {
            'AnythingExpectation' => $this->nodeFactory->createMethodCall('this', 'anything'),
            'IdenticalExpectation' => isset($args[0]) ? $this->nodeFactory->createMethodCall('this', 'identicalTo', [$args[0]->value]) : null,
            'EqualExpectation' => $args[0]->value ?? null,
            'IsAExpectation' => isset($args[0]) ? $this->nodeFactory->createMethodCall('this', 'isInstanceOf', [$args[0]->value]) : null,
            default => null,
        };
    }

    private function createCountMatcher(Expr $count): MethodCall
    {
        if ($count instanceof Int_ && $count->value === 0) {
            return $this->nodeFactory->createMethodCall('this', 'never');
        }
        if ($count instanceof Int_ && $count->value === 1) {
            return $this->nodeFactory->createMethodCall('this', 'once');
        }

        return $this->nodeFactory->createMethodCall('this', 'exactly', [$count]);
    }

    private function literal(Expr $expr): ?string
    {
        return $expr instanceof String_ ? $expr->value : null;
    }

    private function hasOnlyParentCall(ClassMethod $method): bool
    {
        foreach ($method->stmts ?? [] as $stmt) {
            if (!$stmt instanceof Expression || !$stmt->expr instanceof StaticCall
                || !$stmt->expr->class instanceof Name || $stmt->expr->class->toLowerString() !== 'parent') {
                return false;
            }
        }

        return true;
    }
}
