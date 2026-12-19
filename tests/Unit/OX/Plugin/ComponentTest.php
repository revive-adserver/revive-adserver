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

namespace RV\Tests\Unit\OX\Plugin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Component;
use TestEnv;
use Plugins_testExtension1_testGroup1_testComponent1;
use Plugins_testExtension1_testGroup2_testComponent1;
use Plugins_tests;

require_once LIB_PATH . '/Plugin/Component.php';
require_once MAX_PATH . '/lib/OA/Permission/tests/util/TestErrorHandler.php';
/**
 * A class for testing the OX_Component class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class ComponentTest extends TestCase
{
    public function test_isGroupInstalled(): void
    {
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']);
        $this->assertFalse((bool) OX_Component::_isGroupInstalled('testPlugin'));

        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin'] = '';
        $this->assertTrue((bool) OX_Component::_isGroupInstalled('testPlugin'));
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']);
    }

    public function test_isGroupEnabled(): void
    {
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']);
        $this->assertFalse((bool) OX_Component::_isGroupEnabled('testPlugin'));

        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin'] = '';
        $this->assertFalse((bool) OX_Component::_isGroupEnabled('', 'testPlugin'));

        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin'] = '0';
        $this->assertFalse((bool) OX_Component::_isGroupEnabled('testPlugin'));


        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin'] = '1';
        $this->assertTrue((bool) OX_Component::_isGroupEnabled('testPlugin'));

        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']);
    }

    public function test_getComponentGroupsFromDirectory(): void
    {
        $directory = MAX_PATH . '/lib/OX/Plugin/tests/data/testExtensions/testExtension1/';
        $aGroups = OX_Component::_getComponentGroupsFromDirectory($directory);
        $this->assertEquals(2, count($aGroups));
        $this->assertEquals('testGroup1', $aGroups[0]);
        $this->assertEquals('testGroup2', $aGroups[1]);
    }

    public function test_getComponentsFiles(): void
    {
        $directory = MAX_PATH . '/lib/OX/Plugin/tests/data/testExtensions/testExtension1/testGroup2/';
        $aMatches = [];
        $aFiles = OX_Component::_getComponentFilesFromDirectory($directory, true, $aMatches);
        $this->assertEquals(3, count($aFiles));
    }

    public function test_includeComponentFile(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 1];
        $this->assertTrue((bool) OX_Component::_includeComponentFile('testExtension1', 'testGroup1', 'testComponent1'));
        $this->assertTrue(class_exists('Plugins_TestExtension1_TestGroup1_TestComponent1'));
    }

    public function test_getComponentClassName(): void
    {
        $this->assertEquals('Plugins_TestExtension1_TestGroup1_TestComponent1', OX_Component::_getComponentClassName('testExtension1', 'testGroup1', 'testComponent1'));
    }

    public function test_getComponentFilesFromDirectory(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 1];

        $extension = 'testExtension1';
        $group = 'testGroup1';
        $recursive = 0;
        $aResult = OX_Component::_getComponentsFiles($extension, $group, $recursive);
        $this->assertEquals(1, count($aResult));
        $this->assertTrue(isset($aResult['testGroup1']));
        $this->assertEquals(2, count($aResult['testGroup1']));
        $this->assertEquals('testComponent1.class.php', $aResult['testGroup1'][0]);
        $this->assertEquals('testComponent2.class.php', $aResult['testGroup1'][1]);

        $extension = 'testExtension1';
        $group = 'testGroup1';
        $recursive = 1;
        $aResult = OX_Component::_getComponentsFiles($extension, $group, $recursive);
        $this->assertEquals(1, count($aResult));
        $this->assertTrue(isset($aResult['testGroup1']));
        $this->assertEquals(2, count($aResult['testGroup1']));
        $this->assertEquals('testComponent1.class.php', $aResult['testGroup1'][0]);
        $this->assertEquals('testComponent2.class.php', $aResult['testGroup1'][1]);

        $extension = 'testExtension1';
        $group = 'testGroup2';
        $recursive = 0;
        $aResult = OX_Component::_getComponentsFiles($extension, $group, $recursive);
        $this->assertEquals(1, count($aResult));
        $this->assertTrue(isset($aResult['testGroup2']));
        $this->assertEquals(2, count($aResult['testGroup2']));
        $this->assertEquals('testComponent1.class.php', $aResult['testGroup2'][0]);
        $this->assertEquals('testComponent2.class.php', $aResult['testGroup2'][1]);

        $extension = 'testExtension1';
        $group = 'testGroup2';
        $recursive = 1;
        $aResult = OX_Component::_getComponentsFiles($extension, $group, $recursive);
        $this->assertEquals(1, count($aResult));
        $this->assertTrue(isset($aResult['testGroup2']));
        $this->assertEquals(3, count($aResult['testGroup2']));
        $this->assertEquals('testComponent1.class.php', $aResult['testGroup2'][0]);
        $this->assertEquals('testComponent2.class.php', $aResult['testGroup2'][1]);
        $this->assertEquals('testComponent3.class.php', $aResult['testGroup2'][2]);
    }

    public function test_getComponents(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'] = '/lib/OX/Plugin/tests/data/www/admin/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 1, 'testPlugin' => 1];

        $aComponents = OX_Component::getComponents('testExtension1', 'testGroup1', true);

        $this->assertTrue(isset($aComponents['testExtension1:testGroup1:testComponent1']));
        $this->assertEquals('testExtension1', $aComponents['testExtension1:testGroup1:testComponent1']->extension);
        $this->assertEquals('testGroup1', $aComponents['testExtension1:testGroup1:testComponent1']->group);
        $this->assertEquals('testComponent1', $aComponents['testExtension1:testGroup1:testComponent1']->component);
        $this->assertEquals(true, $aComponents['testExtension1:testGroup1:testComponent1']->enabled);

        $this->assertTrue(isset($aComponents['testExtension1:testGroup1:testComponent2']));
        $this->assertEquals('testExtension1', $aComponents['testExtension1:testGroup1:testComponent2']->extension);
        $this->assertEquals('testGroup1', $aComponents['testExtension1:testGroup1:testComponent2']->group);
        $this->assertEquals('testComponent2', $aComponents['testExtension1:testGroup1:testComponent2']->component);
        $this->assertEquals(true, $aComponents['testExtension1:testGroup1:testComponent2']->enabled);

        $aComponents = OX_Component::getComponents('admin', 'testPlugin', false);
        $this->assertTrue(isset($aComponents['admin:testPlugin:testPlugin']));
        $this->assertEquals('admin', $aComponents['admin:testPlugin:testPlugin']->extension);
        $this->assertEquals('testPlugin', $aComponents['admin:testPlugin:testPlugin']->group);
        $this->assertEquals('testPlugin', $aComponents['admin:testPlugin:testPlugin']->component);
        $this->assertEquals(true, $aComponents['admin:testPlugin:testPlugin']->enabled);

        TestEnv::restoreConfig();
    }

    public function test_factory(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 0];

        $oComponent = OX_Component::factory('testExtension1', 'testGroup1', 'testComponent1');
        $this->assertInstanceOf(Plugins_testExtension1_testGroup1_testComponent1::class, $oComponent);
        $this->assertTrue((bool) $oComponent->enabled);
        $this->assertEquals('testExtension1', $oComponent->extension);
        $this->assertEquals('testGroup1', $oComponent->group);
        $this->assertEquals('testComponent1', $oComponent->component);

        $oComponent = OX_Component::factory('testExtension1', 'testGroup2', 'testComponent1');
        $this->assertInstanceOf(Plugins_testExtension1_testGroup2_testComponent1::class, $oComponent);
        $this->assertFalse((bool) $oComponent->enabled);
        $this->assertEquals('testExtension1', $oComponent->extension);
        $this->assertEquals('testGroup2', $oComponent->group);
        $this->assertEquals('testComponent1', $oComponent->component);
    }

    public function test_getComponentIdentifier(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 0];
        $oComponent = OX_Component::factory('testExtension1', 'testGroup1', 'testComponent1');
        $this->assertEquals(
            'testExtension1:testGroup1:testComponent1',
            $oComponent->getComponentIdentifier('testExtension1', 'testGroup1', 'testComponent1'),
        );
    }

    public function test_parseComponentIdentifier(): void
    {
        $aComponent = OX_Component::parseComponentIdentifier('testExtension1:testGroup1:testComponent1');
        $this->assertIsArray($aComponent);
        $this->assertEquals(3, count($aComponent));
        $this->assertEquals('testExtension1', $aComponent['0']);
        $this->assertEquals('testGroup1', $aComponent['1']);
        $this->assertEquals('testComponent1', $aComponent['2']);
    }

    public function test_factoryByComponentIdentifier(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 0];

        $oComponent = OX_Component::factoryByComponentIdentifier('testExtension1:testGroup1:testComponent1');
        $this->assertInstanceOf(Plugins_testExtension1_testGroup1_testComponent1::class, $oComponent);
        $this->assertTrue((bool) $oComponent->enabled);
        $this->assertEquals('testExtension1', $oComponent->extension);
        $this->assertEquals('testGroup1', $oComponent->group);
        $this->assertEquals('testComponent1', $oComponent->component);

        $oComponent = OX_Component::factoryByComponentIdentifier('testExtension1:testGroup2:testComponent1');
        $this->assertInstanceOf(Plugins_testExtension1_testGroup2_testComponent1::class, $oComponent);
        $this->assertFalse((bool) $oComponent->enabled);
        $this->assertEquals('testExtension1', $oComponent->extension);
        $this->assertEquals('testGroup2', $oComponent->group);
        $this->assertEquals('testComponent1', $oComponent->component);
    }

    public function test_callStaticMethod(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testGroup1'] = 1;

        $this->assertEquals('staticMethodResult1', OX_Component::callStaticMethod('testExtension1', 'testGroup1', 'testComponent1', 'staticMethod'));

        $this->assertEquals('staticMethodWithParams1=foo', OX_Component::callStaticMethod('testExtension1', 'testGroup1', 'testComponent1', 'staticMethodWithParams', 'foo'));
    }

    public function test_callOnComponents(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OX/Plugin/tests/data/testExtensions/';
        $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'] = '/lib/OX/Plugin/tests/data/www/admin/plugins/';
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['testGroup1' => 1, 'testGroup2' => 1];

        $aComponents[] = OX_Component::factoryByComponentIdentifier('testExtension1:testGroup1:testComponent1');
        $aComponents[] = OX_Component::factoryByComponentIdentifier('testExtension1:testGroup2:testComponent1');

        $aResult = OX_Component::callOnComponents($aComponents, 'staticMethod');
        $this->assertIsArray($aResult);
        $this->assertEquals(2, count($aResult));
        $this->assertEquals('staticMethodResult1', $aResult['0']);
        $this->assertEquals('staticMethodResult2', $aResult['1']);

        $aResult = OX_Component::callOnComponents($aComponents, 'staticMethodWithParams', ['foo']);
        $this->assertIsArray($aResult);
        $this->assertEquals(2, count($aResult));
        $this->assertEquals('staticMethodWithParams1=foo', $aResult['0']);
        $this->assertEquals('staticMethodWithParams2=foo', $aResult['1']);
    }

    public function test_getFallbackHandler(): void
    {
        $this->assertFalse(class_exists('Plugins_tests'));
        $oHandler = OX_Component::getFallbackHandler('tests');
        $this->assertInstanceOf(Plugins_tests::class, $oHandler);
        $this->assertFalse((bool) $oHandler->enabled);
        $this->assertEquals('tests', $oHandler->extension);
    }
}
