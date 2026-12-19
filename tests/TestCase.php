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

namespace RV\Tests;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunClassInSeparateProcess;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Constraint\Constraint;
use PHPUnit\Framework\MockObject\MockObject;
use OA_ServiceLocator;
use Language_Loader;
use ReflectionClass;
use ReflectionProperty;
use TestEnv;

/**
 * Base class for the Revive Adserver tests.
 *
 * Every test class belongs to a test layer, given as a #[Group] attribute with
 * one of the layer codes in tests/config.php, e.g. #[Group('dal')].
 *
 * Classes in the RV\Tests\Unit namespace use the unit test layers, and never
 * get a database: the test configuration is restored before their first test,
 * and that is all.
 *
 * Classes in the RV\Tests\Integration and RV\Tests\Functional namespaces use
 * the integration test layers. The layer sets up the database environment the
 * class needs (an empty database, the core tables or the default data) before
 * its first test, as the SimpleTest runner does for each test file.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    /** Global variables a test class may change, restored after it */
    private const GLOBAL_STATE = ['_DATE_TIMEZONE_DEFAULT', 'serverTimezone', 'phpAds_DecimalPoint', 'phpAds_ThousandsSeperator', 'session', 'date_format', 'time_format'];

    /** @var array{timezone: string, conf: mixed, pref: array{0?: mixed}, globals: array<string, mixed>} */
    private static array $aGlobalState;

    /** @var array<class-string, bool> Whether each class has tests that run in a separate process */
    private static array $aSeparateProcesses = [];

    /** The superglobals restored after each test */
    private const SUPERGLOBALS = ['_GET', '_POST', '_REQUEST', '_COOKIE', '_SERVER', '_ENV', '_FILES', '_SESSION'];

    /** @var array<string, array<mixed>> The superglobals that were set before the test */
    private array $aSuperglobals;

    /** @var mixed The configuration before the test */
    private mixed $aTestConf;

    /**
     * Tests set request data, such as posted login details or the client's
     * address: keep it from reaching the next test, as the order of the tests
     * may change. SimpleTest ran each test file in its own process.
     */
    #[Before]
    final public function backupSuperglobals(): void
    {
        $this->aSuperglobals = [];
        foreach (self::SUPERGLOBALS as $name) {
            if (isset($GLOBALS[$name])) {
                $this->aSuperglobals[$name] = $GLOBALS[$name];
            }
        }
    }

    #[After]
    final public function restoreSuperglobals(): void
    {
        foreach (self::SUPERGLOBALS as $name) {
            if (array_key_exists($name, $this->aSuperglobals)) {
                $GLOBALS[$name] = $this->aSuperglobals[$name];
            } else {
                unset($GLOBALS[$name]);
            }
        }
    }

    /**
     * Tests change settings, such as enabling the audit trail: keep them from
     * reaching the next test of the class, as the order of the tests may
     * change.
     */
    #[Before]
    final public function backupConfiguration(): void
    {
        $this->aTestConf = $GLOBALS['_MAX']['CONF'] ?? null;
    }

    #[After]
    final public function restoreConfiguration(): void
    {
        $GLOBALS['_MAX']['CONF'] = $this->aTestConf;
    }

    /**
     * The tests that run in a separate process set up the database again
     * there: the connections this process keeps would block dropping it.
     */
    #[After]
    final public function closeConnectionsForSeparateProcesses(): void
    {
        if (self::hasTestsInSeparateProcesses()) {
            TestEnv::closeConnections();
        }
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        self::backupGlobalState();

        [$type, $layer] = self::getTestLayer();
        $GLOBALS['_MAX']['TEST']['test_type'] = $type;
        if (self::isUnitTest()) {
            TestEnv::restoreConfig();
            $GLOBALS['_MAX']['TEST']['layerEnv'] = $layer;
        } else {
            TestEnv::setupEnv($layer);
            if (self::hasTestsInSeparateProcesses()) {
                TestEnv::closeConnections();
            }
        }
    }

    public static function tearDownAfterClass(): void
    {
        [, $layer] = self::getTestLayer();
        TestEnv::uninstallPluginPackages();
        // The plugin manager tests install and uninstall test plugins
        // without TestEnv, which would otherwise forget their DataObjects
        TestEnv::forgetPluginCaches();
        if (!self::isUnitTest()) {
            TestEnv::teardownEnv($layer);
        }

        self::restoreGlobalState();

        parent::tearDownAfterClass();
    }

    /**
     * Expects a mocked method to be called once for each entry of $aCalls,
     * in order, as SimpleTest's expectAt() and setReturnValueAt() did.
     *
     * Each entry is a list of the expected leading arguments (values or PHPUnit
     * constraints), or null not to check them, and optionally the value that
     * call returns.
     *
     * @param list<array{0: ?list<mixed>, 1?: mixed}> $aCalls
     */
    protected function expectCalls(MockObject $mock, string $method, array $aCalls): void
    {
        $index = 0;
        $mock->expects($this->exactly(count($aCalls)))
            ->method($method)
            ->willReturnCallback(function (mixed ...$args) use (&$index, $aCalls, $method): mixed {
                [$aExpected, $return] = ($aCalls[$index++] ?? []) + [null, null];
                foreach ($aExpected ?? [] as $position => $expected) {
                    $message = "Argument {$position} of call {$index} to {$method}()";
                    if ($expected instanceof Constraint) {
                        $this->assertThat($args[$position] ?? null, $expected, $message);
                    } else {
                        $this->assertEquals($expected, $args[$position] ?? null, $message);
                    }
                }

                return $return;
            });
    }

    /**
     * Each test file ran in its own process with SimpleTest: keep the global
     * state the test classes are known to change from leaking into the next.
     */
    private static function backupGlobalState(): void
    {
        $aGlobals = [];
        foreach (self::GLOBAL_STATE as $name) {
            if (array_key_exists($name, $GLOBALS)) {
                $aGlobals[$name] = $GLOBALS[$name];
            }
        }
        self::$aGlobalState = [
            'timezone' => date_default_timezone_get(),
            'conf' => $GLOBALS['_MAX']['CONF'] ?? null,
            // Wrapped, to tell an unset PREF from a null one
            'pref' => array_key_exists('PREF', $GLOBALS['_MAX'] ?? []) ? [$GLOBALS['_MAX']['PREF']] : [],
            'globals' => $aGlobals,
        ];
    }

    private static function restoreGlobalState(): void
    {
        date_default_timezone_set(self::$aGlobalState['timezone']);
        $GLOBALS['_MAX']['CONF'] = self::$aGlobalState['conf'];
        // The preferences, among them the language some formatters use
        if (self::$aGlobalState['pref'] !== []) {
            $GLOBALS['_MAX']['PREF'] = self::$aGlobalState['pref'][0];
        } else {
            unset($GLOBALS['_MAX']['PREF']);
        }
        foreach (self::GLOBAL_STATE as $name) {
            if (array_key_exists($name, self::$aGlobalState['globals'])) {
                $GLOBALS[$name] = self::$aGlobalState['globals'][$name];
            } else {
                unset($GLOBALS[$name]);
            }
        }
        OA_ServiceLocator::instance()->aService = [];

        // The language strings and formats the class loaded are gone, among
        // them $date_format: the loader must load them again when asked
        if (class_exists(Language_Loader::class, false)) {
            (new ReflectionProperty(Language_Loader::class, 'aLastLoaded'))->setValue(null, []);
        }
    }

    private static function hasTestsInSeparateProcesses(): bool
    {
        return self::$aSeparateProcesses[static::class] ??= (function (): bool {
            $oClass = new ReflectionClass(static::class);
            if ($oClass->getAttributes(RunTestsInSeparateProcesses::class) !== [] || $oClass->getAttributes(RunClassInSeparateProcess::class) !== []) {
                return true;
            }
            foreach ($oClass->getMethods() as $oMethod) {
                if ($oMethod->getAttributes(RunInSeparateProcess::class) !== []) {
                    return true;
                }
            }

            return false;
        })();
    }

    private static function isUnitTest(): bool
    {
        return str_starts_with(static::class, __NAMESPACE__ . '\\Unit\\');
    }

    /**
     * @return array{string, string} The test type (unit or integration) and layer code
     */
    private static function getTestLayer(): array
    {
        $type = match (true) {
            self::isUnitTest() => 'unit',
            str_starts_with(static::class, __NAMESPACE__ . '\\Integration\\'),
            str_starts_with(static::class, __NAMESPACE__ . '\\Functional\\') => 'integration',
            default => throw new \LogicException(static::class . ' is not in the RV\\Tests\\Unit, RV\\Tests\\Integration or RV\\Tests\\Functional namespace'),
        };

        $aLayers = [];
        for ($class = new ReflectionClass(static::class); $class; $class = $class->getParentClass()) {
            foreach ($class->getAttributes(Group::class) as $attribute) {
                $group = $attribute->newInstance()->name();
                if (isset($GLOBALS['_MAX']['TEST']["{$type}_layers"][$group])) {
                    $aLayers[$group] = $group;
                }
            }
        }

        if (count($aLayers) !== 1) {
            throw new \LogicException(static::class . " must have exactly one #[Group] with a {$type} test layer code from tests/config.php, found: " . (implode(', ', $aLayers) ?: 'none'));
        }

        return [$type, reset($aLayers)];
    }
}
