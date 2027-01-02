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

namespace RV\Tests\Unit\OX\Extension\deliveryLog;

use OX_Extension_DeliveryLog_Setup;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Plugin.php';
require_once LIB_PATH . '/Extension/deliveryLog/Setup.php';
require_once LIB_PATH . '/Extension/deliveryLog/DeliveryLog.php';
/**
 * A class for testing the OX_Extension_DeliveryLog_Setup class.
 *
 * @package    OpenXExtension
 * @subpackage TestSuite
 */
#[Group('plg')]
class SetupTest extends TestCase
{
    public function testGetDependencyOrderedPlugins(): void
    {
        $oSetup = $this->createPartialMock(OX_Extension_DeliveryLog_Setup::class, ['getComponentsDependencies']);

        $aAllComponentsDependencies = $this->_getDependencies();
        $aComponentsToSchedule = ['extension1:group1:component2', 'extension1:group1:component3'];
        $oSetup->method('getComponentsDependencies')->willReturn($aAllComponentsDependencies);
        // second parameter is mocked so we just pass array
        $aOrdered = $oSetup->getDependencyOrderedPlugins($aComponentsToSchedule, []);
        $aExpected = [
            'extension1:group1:component3',
            'extension1:group1:component2',
        ];
        $this->assertEquals($aExpected, $aOrdered);
    }

    public function testGetComponentsDependencies(): void
    {
        $oSetup = $this->createPartialMock(OX_Extension_DeliveryLog_Setup::class, ['_factoryComponentById']);

        $aFactoryComponents = [
            'extension1:group1:component1' => new PluginTestComponent1(),
            'extension1:group1:component2' => new PluginTestComponent2(),
            'extension1:group1:component3' => new PluginTestComponent3(),
        ];
        $oSetup->method('_factoryComponentById')->willReturnCallback(
            fn ($componentId) => $aFactoryComponents[$componentId] ?? null,
        );
        $aDependencies = $oSetup->getComponentsDependencies(
            [
                'hook1' => [
                    'extension1:group1:component1',
                    'extension1:group1:component2',
                ],
                'hook2' => [
                    'extension1:group1:component3',
                ],
            ],
        );
        $aExpectedDependencies = $this->_getDependencies();

        $this->assertEquals($aExpectedDependencies, $aDependencies);
    }

    public function _getDependencies()
    {
        return [
            'extension1:group1:component1' => [
                'extension1:group1:component2', // component1 depends on component2
            ],
            'extension1:group1:component2' => [
                'extension1:group1:component3', // component2 depends on component3
            ],
            'extension1:group1:component3' => [ // component3 do not depend on anything
            ],
        ];
    }

    public function testGetExtensionGroupComponentFromId(): void
    {
        $aExpected = ['extensionName', 'groupName', 'componentName'];
        $ret = OX_Extension_DeliveryLog_Setup::getExtensionGroupComponentFromId('extensionName:groupName:componentName');
        $this->assertEquals($aExpected, $ret);
    }

    public function testGeneratePluginsCode(): void
    {
        $oSetup = $this->createPartialMock(OX_Extension_DeliveryLog_Setup::class, ['getFilePathToPlugin']);

        $testDataDir = LIB_PATH . '/Extension/deliveryLog/tests/data/';
        $aPluginFiles = [
            'extension1:group1:component1' => $testDataDir . 'logBoo.delivery.php',
            'extension1:group1:component2' => $testDataDir . 'logFoo.delivery.php',
        ];
        $oSetup->method('getFilePathToPlugin')->willReturnCallback(
            fn ($extensionType, $group, $component) => $aPluginFiles["{$extensionType}:{$group}:{$component}"] ?? null,
        );

        $aHooks = [
            'hook1' => [
                'extension1:group1:component1',
                'extension1:group1:component2',
            ],
        ];
        $code = $oSetup->generatePluginsCode($aHooks);
        $this->assertMatchesRegularExpression('/foo/', $code);
        $this->assertMatchesRegularExpression('/boo/', $code);
    }

    public function testInstallComponents(): void
    {
        $oSetup = $this->createPartialMock(OX_Extension_DeliveryLog_Setup::class, ['_getComponents', '_logError', '_factoryComponentById']);
        $aComponents = [
            new PluginTestComponent1(),
            new PluginTestComponent2(),
        ];
        $oSetup->method('_getComponents')->willReturn($aComponents);
        $ret = $oSetup->installComponents('boo', ['boo']);
        $this->assertTrue((bool) $ret);

        // test that it recovers
        $aComponents[] = new PluginTestComponent3();
        $oSetup = $this->createPartialMock(OX_Extension_DeliveryLog_Setup::class, ['_getComponents', '_logError', '_factoryComponentById']);
        $oSetup->method('_getComponents')->willReturn($aComponents);
        $aFactoryComponents = [
            'extension1:group1:component1' => new PluginTestComponent1(),
            'extension1:group1:component2' => new PluginTestComponent2(),
            'extension1:group1:component3' => new PluginTestComponent3(),
        ];
        $oSetup->method('_factoryComponentById')->willReturnCallback(
            fn ($componentId) => $aFactoryComponents[$componentId] ?? null,
        );

        $ret = $oSetup->installComponents('boo', ['boo']);
        $this->assertFalse((bool) $ret);
        foreach ($aComponents as $component) {
            if (!is_a($component, 'PluginTestComponent3')) {
                $this->assertTrue((bool) $component->checkRecovered());
            }
        }
    }
}
