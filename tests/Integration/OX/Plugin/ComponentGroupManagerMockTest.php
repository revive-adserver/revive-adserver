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

namespace RV\Tests\Integration\OX\Plugin;

use OA_Admin_Menu;
use OA_Admin_Menu_Section;
use OA_Admin_Settings;
use OA_Cache;
use OA_DB;
use OA_DB_Table;
use OA_Environment_Manager;
use OA_UpgradeAuditor;
use OA_Version_Controller;
use OX_ParserBase;
use OX_Plugin_ComponentGroupManager;
use OX_Plugin_UpgradeComponentGroup;
use PHPUnit\Framework\Attributes\Group;
use ReflectionMethod;
use RV\Tests\TestCase;

require_once LIB_PATH . '/Plugin/ComponentGroupManager.php';
require_once LIB_PATH . '/Plugin/ParserBase.php';
/**
 * A class for testing the OX_Plugin_ComponentGroupManager class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class ComponentGroupManagerMockTest extends TestCase
{
    public $testpathData = '/lib/OX/Plugin/tests/data/';
    public $testpathPackages = '/lib/OX/Plugin/tests/data/plugins/etc/';
    public $testpathPluginsAdmin = '/lib/OX/Plugin/tests/data/www/admin/plugins/';


    public function test_init(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        $aConf = $GLOBALS['_MAX']['CONF'];
        $this->assertEquals($aConf['pluginPaths']['packages'], $oManager->pathPackages);
        $this->assertEquals($aConf['pluginPaths']['plugins'], $oManager->pathPlugins);
        $this->assertEquals($aConf['pluginPaths']['admin'], $oManager->pathPluginsAdmin);
        $this->assertEquals($aConf['pluginPaths']['var'] . 'DataObjects/', $oManager->pathDataObjects);
    }

    public function test_instantiateClass(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        $this->assertFalse((bool) $oManager->_instantiateClass(''));
        $this->assertFalse((bool) $oManager->_instantiateClass('foo'));
        $this->assertTrue((bool) $oManager->_instantiateClass('stdClass'));

        $fixture = new class ('world') {
            public function __construct(public string $hello)
            {
            }
        };
        $class = $fixture::class;
        $oFoo = $oManager->_instantiateClass($class, ['hello']);
        $this->assertInstanceOf($class, $oFoo);
        $this->assertSame('hello', $oFoo->hello);
    }

    public function test_buildDependencyArray(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            'getFilePathToXMLInstall',
            'parseXML',
            'getComponentGroupVersion',
        ]);

        $aComponentGroup['foo'] = [
            'name' => 'foo',
            'install' => ['syscheck' => ['depends' => []]],
        ];
        $aComponentGroup['bar'] = [
            'name' => 'bar',
            'install' => ['syscheck' => ['depends' => [0 => ['name' => 'foo', 'version' => '1.0.0']]]],
        ];
        $aComponentGroup['bar1'] = [
            'name' => 'bar1',
            'install' => ['syscheck' => ['depends' => [0 => ['name' => 'foo', 'version' => '1.0.0']]]],
        ];
        $this->expectCalls($oManager, 'parseXML', [[null, $aComponentGroup['bar']], [null, $aComponentGroup['foo']], [null, $aComponentGroup['bar']], [null, $aComponentGroup['foo']], [null, $aComponentGroup['bar']], [null, $aComponentGroup['bar1']]]);

        $fileBar = MAX_PATH . $this->testpathData . 'bar.xml';
        $fileBar1 = MAX_PATH . $this->testpathData . 'bar1.xml';
        $fileFoo = MAX_PATH . $this->testpathData . 'foo.xml';

        // Test 1 - missing xml file
        $aConf = ['bar' => 0];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = $aConf;
        $this->expectCalls($oManager, 'getFilePathToXMLInstall', [
            [null, ''],
            [null, $fileBar],
            [null, $fileBar],
            [null, $fileFoo],
            [null, $fileBar],
            [null, $fileFoo],
            [null, $fileBar1],
        ]);
        $oManager->aErrors = [];
        $aResult = $oManager->_buildDependencyArray();
        $this->assertIsArray($aResult);
        $this->assertEquals(0, count($aResult));
        $this->assertEquals(1, count($oManager->aErrors));

        // Test 2 - missing dependency : bar depends on foo but foo is not installed
        $aConf = ['bar' => 0];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = $aConf;

        $oManager->aErrors = [];
        $aResult = $oManager->_buildDependencyArray();
        $this->assertIsArray($aResult);
        $this->assertEquals(2, count($aResult));
        $this->assertEquals(1, count($oManager->aErrors));

        $this->assertEquals(OX_PLUGIN_DEPENDENCY_NOTFOUND, $aResult['bar']['dependsOn']['foo']);
        $this->assertEquals('bar', $aResult['foo']['isDependedOnBy'][0]);

        // Test 3 - missing dependency : bar depends on foo but foo is the wrong version
        $aConf = ['foo' => 1, 'bar' => 0];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = $aConf;

        $this->expectCalls($oManager, 'getComponentGroupVersion', [
            [null, '0.1.1-alpha'],
            [null, '1.0.0'],
            [null, '1.0.0'],
        ]);
        $oManager->aErrors = [];
        $aResult = $oManager->_buildDependencyArray();
        $this->assertIsArray($aResult);
        $this->assertEquals(2, count($aResult));
        $this->assertEquals(1, count($oManager->aErrors));

        $this->assertEquals(OX_PLUGIN_DEPENDENCY_BADVERSION, $aResult['bar']['dependsOn']['foo']);
        $this->assertEquals('bar', $aResult['foo']['isDependedOnBy'][0]);

        // Test 4 - dependencies ok
        $aConf = ['foo' => 1, 'bar' => 0, 'bar1' => 0];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = $aConf;

        $oManager->aErrors = [];
        $aResult = $oManager->_buildDependencyArray();
        $this->assertIsArray($aResult);
        $this->assertEquals(3, count($aResult));
        $this->assertEquals(0, count($oManager->aErrors));

        $this->assertEquals('1.0.0', $aResult['bar']['dependsOn']['foo']);
        $this->assertEquals('bar', $aResult['foo']['isDependedOnBy'][0]);

        $this->assertEquals('1.0.0', $aResult['bar1']['dependsOn']['foo']);
        $this->assertEquals('bar1', $aResult['foo']['isDependedOnBy'][1]);


        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo']);
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['bar']);
    }

    public function test_saveDependencyArray(): void
    {
        $oCache = $this->createPartialMock(OA_Cache::class, [
            'save',
            'setFileNameProtection',
        ]);
        $this->expectCalls($oCache, 'save', [[null, false], [null, true]]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getOA_Cache',
        ]);
        $oManager->expects($this->exactly(2))->method('_getOA_Cache')->willReturn($oCache);

        $aTest = ['dependsOn' => ['foo' => ['bar' => ['installed' => 1, 'enabled' => 0]]]];
        $this->assertFalse((bool) $oManager->_saveDependencyArray($aTest));
        $this->assertTrue((bool) $oManager->_saveDependencyArray($aTest));
    }

    public function test_loadDependencyArray(): void
    {
        $oCache = $this->createPartialMock(OA_Cache::class, [
            'load',
            'setFileNameProtection',
        ]);
        $aTest['isDependedOnBy'] = ['foo' => ['bar' => ['installed' => true, 'enabled' => false]]];
        $aTest['dependsOn'] = ['bar' => ['foo' => ['installed' => true, 'enabled' => true]]];
        $this->expectCalls($oCache, 'load', [[null, false], [null, $aTest]]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getOA_Cache',
        ]);
        $oManager->expects($this->exactly(2))->method('_getOA_Cache')->willReturn($oCache);

        $this->assertFalse((bool) $oManager->_loadDependencyArray($aTest));
        $aResult = $oManager->_loadDependencyArray();
        $this->assertIsArray($aResult);
        $this->assertEquals(2, count($aResult));
        $this->assertEquals(1, count($aResult['dependsOn']));
        $this->assertEquals(1, count($aResult['isDependedOnBy']));
        $this->assertTrue(isset($aResult['isDependedOnBy']['foo']['bar']));
        $this->assertTrue(isset($aResult['dependsOn']['bar']['foo']));
        $this->assertEquals(true, $aResult['isDependedOnBy']['foo']['bar']['installed']);
        $this->assertEquals(true, $aResult['dependsOn']['bar']['foo']['installed']);
        $this->assertEquals(false, $aResult['isDependedOnBy']['foo']['bar']['enabled']);
        $this->assertEquals(true, $aResult['dependsOn']['bar']['foo']['enabled']);
    }

    public function test_isEnabled(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo'] = 0;
        $this->assertFalse((bool) $oManager->isEnabled('foo'));
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo'] = 1;
        $this->assertTrue((bool) $oManager->isEnabled('foo'));
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo']);
    }

    public function test_getPathToComponentGroup(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        $path = $oManager->getPathToComponentGroup('testplugin');
        $confpath = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $this->assertEquals($path, MAX_PATH . $confpath . 'testplugin/');
    }

    public function test_getFilePathToMDB2Schema(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        $path = $oManager->getFilePathToMDB2Schema('testplugin', 'testschema');
        $confpath = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $this->assertEquals($path, MAX_PATH . $confpath . 'testplugin/etc/testschema.xml');
    }

    public function test_getFilePathToXMLInstall(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        // The file needs to exist for this method to return now
        $file = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] . 'testplugin/testplugin.xml';
        // The packages folder exists only once a plugin has been installed
        $packagesPath = dirname($file, 2);
        $createdPackagesPath = !is_dir($packagesPath);
        mkdir(dirname($file), 0777, true);
        touch($file);
        $result = $oManager->getFilePathToXMLInstall('testplugin');
        $this->assertEquals($file, $result);
        unlink($file);
        rmdir(dirname($file));
        if ($createdPackagesPath) {
            rmdir($packagesPath);
        }

        // Check that if the file doesn't exist, but it can be found in the old /extensions path, that this is returned.
        // NOTE: This requires the test env to have write permissions to /path/to/openx/
        $file = str_replace('/plugins/', '/extensions/', $file);
        if (is_writable(MAX_PATH)) {
            mkdir(dirname($file), 0777, true);
            touch($file);
            $result = $oManager->getFilePathToXMLInstall('testplugin');
            $this->assertEquals($file, $result);
            unlink($file);
            rmdir(dirname($file));
        }
    }

    public function test_checkFiles(): void
    {
        $aFiles[] = ['path' => OX_PLUGIN_ADMINPATH . '/templates/', 'name' => 'testPlugin.html'];
        $aFiles[] = ['path' => OX_PLUGIN_ADMINPATH . '/images/', 'name' => 'testPlugin2.jpg'];
        $aFiles[] = ['path' => OX_PLUGIN_ADMINPATH . '/', 'name' => 'testPlugin-index.php'];

        $aFiles[] = ['path' => OX_PLUGIN_PLUGINPATH, 'name' => 'testPluginPackage.readme.txt'];

        $aFiles[] = ['path' => OX_PLUGIN_GROUPPATH . '/', 'name' => 'processPreferences.php'];
        $aFiles[] = ['path' => OX_PLUGIN_GROUPPATH . '/etc/', 'name' => 'tables_testplugin.xml'];
        $aFiles[] = ['path' => OX_PLUGIN_GROUPPATH . '/etc/DataObjects/', 'name' => 'Testplugin_table.php'];

        $name = 'testPlugin';
        $oManager = new OX_Plugin_ComponentGroupManager();

        $this->assertFalse((bool) $oManager->_checkFiles($name, $aFiles));

        $oManager->aErrors = [];
        $oManager->pathPackages = $this->testpathPackages;
        $oManager->pathPluginsAdmin = $this->testpathPluginsAdmin;
        $this->assertTrue((bool) $oManager->_checkFiles($name, $aFiles));

        if ($oManager->countErrors()) {
            foreach ($oManager->aErrors as $msg) {
                $this->assertTrue(false, $msg);
            }
        }
    }

    public function test_checkNavigationCheckers(): void
    {
        $aFiles[] = ['path' => OX_PLUGIN_ADMINPATH . '/navigation/', 'name' => 'testPluginChecker.php'];

        $aCheckers = [];
        $name = 'testPlugin';

        $oManager = new OX_Plugin_ComponentGroupManager();
        $oManager->aErrors = [];
        $oManager->pathPackages = $this->testpathPackages;
        $oManager->pathPluginsAdmin = $this->testpathPluginsAdmin;

        // No checkers return true
        $this->assertTrue((bool) $oManager->_checkNavigationCheckers($name, $aCheckers, $aFiles));

        // File not found
        $oManager->aErrors = [];
        $aCheckers = [];
        $aCheckers[] = ['class' => 'Plugins_Admin_TestPlugin_TestPluginChecker2', 'include' => 'testPluginChecker2.php'];
        $this->assertFalse((bool) $oManager->_checkNavigationCheckers($name, $aCheckers, $aFiles));

        // Class not found
        $oManager->aErrors = [];
        $aCheckers = [];
        $aCheckers[] = ['class' => 'Plugins_Admin_TestPlugin_TestPluginChecker2', 'include' => 'testPluginChecker.php'];
        $this->assertFalse((bool) $oManager->_checkNavigationCheckers($name, $aCheckers, $aFiles));

        // Checker found
        $oManager->aErrors = [];
        $aCheckers = [];
        $aCheckers[] = ['class' => 'Plugins_Admin_TestPlugin_TestPluginChecker', 'include' => 'testPluginChecker.php'];
        $this->assertTrue((bool) $oManager->_checkNavigationCheckers($name, $aCheckers, $aFiles));

        if ($oManager->countErrors()) {
            foreach ($oManager->aErrors as $msg) {
                $this->assertTrue(false, $msg);
            }
        }
    }

    public function test_runScript(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();
        $oManager->pathPackages = $this->testpathPackages;
        global $testScriptResult;
        $this->assertNull($testScriptResult);
        $this->assertTrue((bool) $oManager->_runScript('testPlugin', 'testScript.php'));
        $this->assertTrue((bool) $testScriptResult);
    }

    public function test_runTasks_Pass(): void
    {
        $oManager = $this->createPartialMock(ComponentGroupManagerTaskDouble::class, [
            'task1',
            'task2',
        ]);

        $this->expectCalls($oManager, 'task1', [
            [['foo'], true],
        ]);
        $this->expectCalls($oManager, 'task2', [
            [['bar'], true],
        ]);

        $aTaskList[] = [
            'method' => 'task1',
            'params' => ['foo'],
        ];
        $aTaskList[] = [
            'method' => 'task2',
            'params' => ['bar'],
        ];

        $this->assertTrue((bool) $oManager->_runTasks('testPlugin', $aTaskList));
    }

    public function test_runTasks_Fail(): void
    {
        $oManager = $this->createPartialMock(ComponentGroupManagerTaskDouble::class, [
            'task1',
            'task2',
        ]);

        $this->expectCalls($oManager, 'task1', [
            [['foo'], false],
        ]);
        $oManager->expects($this->never())->method('task2');

        $aTaskList[] = [
            'method' => 'task1',
            'params' => ['foo'],
        ];
        $aTaskList[] = [
            'method' => 'task2',
            'params' => ['bar'],
        ];

        $this->assertFalse((bool) $oManager->_runTasks('testPlugin', $aTaskList));
    }

    public function test_runTasks_FailRollback(): void
    {
        $oManager = $this->createPartialMock(ComponentGroupManagerTaskDouble::class, [
            'task1',
            'task2',
            'untask1',
            'untask2',
        ]);

        $this->expectCalls($oManager, 'task1', [
            [['foo'], true],
        ]);
        $this->expectCalls($oManager, 'task2', [
            [['bar'], false],
        ]);

        $this->expectCalls($oManager, 'untask1', [
            [['foo'], true],
        ]);
        $this->expectCalls($oManager, 'untask2', [
            [['bar'], true],
        ]);


        $aTaskList[] = [
            'method' => 'task1',
            'params' => ['foo'],
        ];
        $aTaskList[] = [
            'method' => 'task2',
            'params' => ['bar'],
        ];
        $aUndoList[] = [
            'method' => 'untask2',
            'params' => ['bar'],
        ];
        $aUndoList[] = [
            'method' => 'untask1',
            'params' => ['foo'],
        ];

        $this->assertFalse((bool) $oManager->_runTasks('testPlugin', $aTaskList, $aUndoList));
    }

    public function test_runTasks_FailRollbackFail(): void
    {
        $oManager = $this->createPartialMock(ComponentGroupManagerTaskDouble::class, [
            'task1',
            'task2',
            'untask1',
            'untask2',
        ]);

        $this->expectCalls($oManager, 'task1', [
            [['foo'], true],
        ]);
        $this->expectCalls($oManager, 'task2', [
            [['bar'], false],
        ]);

        $oManager->expects($this->never())->method('untask1');
        $this->expectCalls($oManager, 'untask2', [
            [['bar'], false],
        ]);


        $aTaskList[] = [
            'method' => 'task1',
            'params' => ['foo'],
        ];
        $aTaskList[] = [
            'method' => 'task2',
            'params' => ['bar'],
        ];
        $aUndoList[] = [
            'method' => 'untask2',
            'params' => ['bar'],
        ];
        $aUndoList[] = [
            'method' => 'untask1',
            'params' => ['foo'],
        ];

        $this->assertFalse((bool) $oManager->_runTasks('testPlugin', $aTaskList, $aUndoList));
    }

    public function test_parseXML(): void
    {
        $oParser = $this->createPartialMock(OX_ParserBase::class, [
            'setInputFile',
            'parse',
        ]);
        $oParser->expects($this->once())->method('setInputFile')->willReturn(true);
        $oParser->expects($this->once())->method('parse')->willReturn(true);
        $oParser->aPlugin = [
            1 => 'test1',
            2 => 'test2',
        ];
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
        ]);
        $oManager->expects($this->once())->method('_instantiateClass')->willReturn($oParser);

        // Test 1 - missing xml file
        $this->assertFalse((bool) $oManager->parseXML('test.xml', ''));

        // Test 2 - success
        $fileFoo = MAX_PATH . $this->testpathData . 'foo.xml';
        $result = $oManager->parseXML($fileFoo, '');
        $this->assertIsArray($result);
        $this->assertEquals(2, count($result));
        $this->assertEquals('test1', $result[1]);
        $this->assertEquals('test2', $result[2]);
    }

    public function test_getComponentGroupSettingsArray(): void
    {
        $oManager = new OX_Plugin_ComponentGroupManager();

        $GLOBALS['_MAX']['CONF']['test'] = [
            'foo' => 1,
            'bar' => 0,
        ];
        $aComponentGroups = $oManager->getComponentGroupSettingsArray('test');
        $this->assertIsArray($aComponentGroups);
        $this->assertEquals(2, count($aComponentGroups));
        $this->assertEquals(1, $aComponentGroups['foo']);
        $this->assertEquals(0, $aComponentGroups['bar']);
        unset($GLOBALS['_MAX']['CONF']['test']);
        $aComponentGroups = $oManager->getComponentGroupSettingsArray('test');
        $this->assertIsArray($aComponentGroups);
        $this->assertEquals(0, count($aComponentGroups));
    }

    public function test_getComponentGroupVersion(): void
    {
        $oVerCtrl = $this->createPartialMock(OA_Version_Controller::class, [
            'getApplicationVersion',
        ]);
        $this->expectCalls($oVerCtrl, 'getApplicationVersion', [
            [['foo'], '0.1'],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getVersionController',
        ]);

        $oManager->expects($this->once())->method('_getVersionController')->willReturn($oVerCtrl);

        $result = $oManager->getComponentGroupVersion('foo');
        $this->assertEquals('0.1', $result);
    }


    public function test_setPlugin(): void
    {
        $oConfig = $this->createPartialMock(OA_Admin_Settings::class, [
            'settingChange',
            'writeConfigChange',
        ]);
        $oConfig->expects($this->once())->method('settingChange')->willReturn(true);
        $oConfig->expects($this->once())->method('writeConfigChange')->willReturn(true);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
        ]);
        $oManager->expects($this->once())->method('_instantiateClass')->willReturn($oConfig);

        $oManager->_setPlugin('test');
    }

    public function test_enableComponentGroup(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_setPlugin',
        ]);
        $this->expectCalls($oManager, '_setPlugin', [[null, true], [null, false]]);

        $this->assertTrue((bool) $oManager->enableComponentGroup('test', 'test'));
        $this->assertFalse((bool) $oManager->enableComponentGroup('test', 'test'));
    }

    public function test_disableComponentGroup(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_setPlugin',
        ]);
        $this->expectCalls($oManager, '_setPlugin', [[null, true], [null, false]]);

        $this->assertTrue((bool) $oManager->disableComponentGroup('test', 'test'));
        $this->assertFalse((bool) $oManager->disableComponentGroup('test', 'test'));
    }

    public function test_getSchemaInfo(): void
    {
        $oVerCtrl = $this->createPartialMock(OA_Version_Controller::class, [
            'getSchemaVersion',
        ]);
        $this->expectCalls($oVerCtrl, 'getSchemaVersion', [
            [['foo'], '999'],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getVersionController',
        ]);

        $oManager->expects($this->once())->method('_getVersionController')->willReturn($oVerCtrl);

        $this->assertEquals('999', $oManager->getSchemaInfo('foo'));
    }

    public function test_getComponentGroupInfo(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            'getSchemaInfo',
            'parseXML',
        ]);

        (new ReflectionMethod(OX_Plugin_ComponentGroupManager::class, '__construct'))->invoke($oManager);
        $oManager->pathPackages = $this->testpathPackages;
        $oManager->pathPluginsAdmin = $this->testpathPluginsAdmin;

        $aComponentGroup1 = [
            '1' => 'foo',
            '2' => 'bar',
            'install' => ['schema' => ['mdb2schema' => 'fooschema']],
        ];
        $aComponentGroup2 = [
            '1' => 'foo',
            '2' => 'bar',
            'install' => ['conf' => ['settings' => [['visible' => 1, 1, 2]], 'preferences' => [0, 1, 2]]],
        ];
        $this->expectCalls($oManager, 'parseXML', [
            [null, $aComponentGroup1],
            [null, $aComponentGroup2],
        ]);
        $this->expectCalls($oManager, 'getSchemaInfo', [
            [['fooschema'], '999'],
            [null, false],
        ]);

        $aResult = $oManager->getComponentGroupInfo('testPlugin');
        $this->assertIsArray($aResult);
        $this->assertEquals(9, count($aResult));
        $this->assertEquals('foo', $aResult[1]);
        $this->assertEquals('bar', $aResult[2]);
        $this->assertEquals('fooschema', $aResult['schema_name']);
        $this->assertEquals('999', $aResult['schema_version']);


        $aResult = $oManager->getComponentGroupInfo('testPlugin');
        $this->assertIsArray($aResult);
        $this->assertEquals(7, count($aResult));
        $this->assertEquals('foo', $aResult[1]);
        $this->assertEquals('bar', $aResult[2]);
        $this->assertFalse(isset($aResult['schema_name']));
        $this->assertFalse(isset($aResult['schema_version']));
        $this->assertTrue((bool) $aResult['settings']);
        $this->assertTrue((bool) $aResult['preferences']);
    }

    public function test_registerPluginVersion(): void
    {
        $oVerCtrl = $this->createPartialMock(OA_Version_Controller::class, [
            'putApplicationVersion',
        ]);
        $this->expectCalls($oVerCtrl, 'putApplicationVersion', [
            [['0.1', 'test'], '0.1'],
            [['0.1', 'test'], 0.1],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getVersionController',
        ]);

        $oManager->expects($this->exactly(2))->method('_getVersionController')->willReturn($oVerCtrl);

        $this->assertTrue((bool) $oManager->_registerPluginVersion('test', '0.1'));
        $this->assertFalse((bool) $oManager->_registerPluginVersion('test', '0.1'));
    }

    public function test_registerSchemaVersion(): void
    {
        $oVerCtrl = $this->createPartialMock(OA_Version_Controller::class, [
            'putSchemaVersion',
        ]);
        $this->expectCalls($oVerCtrl, 'putSchemaVersion', [
            [['test', '999'], '999'],
            [['test', '999'], true],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getVersionController',
        ]);

        $oManager->expects($this->exactly(2))->method('_getVersionController')->willReturn($oVerCtrl);

        $this->assertTrue((bool) $oManager->_registerSchemaVersion('test', '999'));
        $this->assertFalse((bool) $oManager->_registerSchemaVersion('test', '999'));
    }

    public function test_unregisterSchemaVersion(): void
    {
        $oVerCtrl = $this->createPartialMock(OA_Version_Controller::class, [
            'removeVariable',
        ]);
        $this->expectCalls($oVerCtrl, 'removeVariable', [
            [['test'], true],
            [['test'], false],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getVersionController',
        ]);

        $oManager->expects($this->exactly(2))->method('_getVersionController')->willReturn($oVerCtrl);

        $this->assertTrue((bool) $oManager->_unregisterSchemaVersion('test'));
        $this->assertFalse((bool) $oManager->_unregisterSchemaVersion('test'));
    }

    public function test_unregisterPluginVersion(): void
    {
        $oVerCtrl = $this->createPartialMock(OA_Version_Controller::class, [
            'removeVersion',
        ]);
        $this->expectCalls($oVerCtrl, 'removeVersion', [
            [['test'], true],
            [['test'], false],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getVersionController',
        ]);

        $oManager->expects($this->exactly(2))->method('_getVersionController')->willReturn($oVerCtrl);

        $this->assertTrue((bool) $oManager->_unregisterPluginVersion('test'));
        $this->assertFalse((bool) $oManager->_unregisterPluginVersion('test'));
    }

    public function test_registerSettings(): void
    {
        $oConfig = $this->createPartialMock(OA_Admin_Settings::class, [
            'settingChange',
            'writeConfigChange',
        ]);
        $oConfig->expects($this->exactly(4))->method('settingChange')->willReturn(true);
        $this->expectCalls($oConfig, 'writeConfigChange', [[null, true], [null, false]]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
        ]);
        $oManager->expects($this->exactly(2))->method('_instantiateClass')->willReturn($oConfig);

        $aSettings[] = [
            'section' => 'foo',
            'key' => 'foo1',
            'data' => 'bar1',
        ];
        $aSettings[] = [
            'section' => 'foo',
            'key' => 'foo2',
            'data' => 'bar2',
        ];
        $this->assertTrue((bool) $oManager->_registerSettings('testPlugin', $aSettings));
        $this->assertFalse((bool) $oManager->_registerSettings('testPlugin', $aSettings));
    }

    public function test_unregisterSettings(): void
    {
        $oConfig = $this->createPartialMock(OA_Admin_Settings::class, [
            'writeConfigChange',
        ]);
        $this->expectCalls($oConfig, 'writeConfigChange', [[null, true], [null, false]]);
        $oConfig->aConf['pluginGroupComponents'] = ['test' => 1];
        $oConfig->aConf['test'] = ['key' => 'val'];
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
        ]);
        $oManager->expects($this->exactly(2))->method('_instantiateClass')->willReturn($oConfig);

        $aSettings[] = [
            'section' => 'foo',
            'key' => 'foo1',
            'data' => 'bar1',
        ];
        $aSettings[] = [
            'section' => 'foo',
            'key' => 'foo2',
            'data' => 'bar2',
        ];
        $this->assertEquals(1, count($oConfig->aConf['pluginGroupComponents']));
        $this->assertEquals(1, count($oConfig->aConf['test']));
        $this->assertTrue((bool) $oManager->_unregisterSettings('test'));
        $this->assertEquals(0, count($oConfig->aConf['pluginGroupComponents']));
        $this->assertFalse(isset($oConfig->aConf['test']));
        $this->assertFalse((bool) $oManager->_unregisterSettings('test'));
    }

    public function test_checkSystemEnvironment(): void
    {
        $oEnvMgr = $this->createPartialMock(OA_Environment_Manager::class, [
            'getPHPInfo',
            '_checkCriticalPHP',
        ]);
        $this->expectCalls($oEnvMgr, 'getPHPInfo', [
            [null, ['version' => '4.3.12']],
            [null, ['version' => '4.3.10']],
        ]);
        $this->expectCalls($oEnvMgr, '_checkCriticalPHP', [
            [null, OA_ENV_ERROR_PHP_NOERROR],
            [null, OA_ENV_ERROR_PHP_NOERROR + 10],
        ]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
        ]);
        $oManager->expects($this->exactly(2))->method('_instantiateClass')->willReturn($oEnvMgr);

        $aPhp[] = [
            'name' => 'version',
            'value' => '4.3.11',
        ];
        $this->assertTrue((bool) $oManager->_checkSystemEnvironment('testPlugin', $aPhp));
        $this->assertFalse((bool) $oManager->_checkSystemEnvironment('testPlugin', $aPhp));
    }

    public function test_checkDatabaseEnvironment(): void
    {
        // make sure that there is a global database connection object
        $oDbh = OA_DB::singleton();
        $phptype = $oDbh->phptype;
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
        ]);

        // Test 1 - plugin has no specific database requirements
        $aDbms = [];
        $this->assertTrue((bool) $oManager->_checkDatabaseEnvironment('testPlugin', $aDbms));

        // Test 2 - plugin does not support user database
        $aDbms[0] = [
            'name' => $phptype,
            'supported' => 0,
        ];
        $this->assertFalse((bool) $oManager->_checkDatabaseEnvironment('testPlugin', $aDbms));

        // Test 3 - plugin does support user database
        $aDbms[0] = [
            'name' => $phptype,
            'supported' => 1,
        ];
        $this->assertTrue((bool) $oManager->_checkDatabaseEnvironment('testPlugin', $aDbms));
    }

    public function test_checkDependenciesForInstallOrEnable(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            'getComponentGroupVersion',
        ]);


        $this->expectCalls($oManager, 'getComponentGroupVersion', [
            [null, '0.1'],
            [null, '1.0'],
        ]);


        // Test 1 - fails because testPlugin depends on foo which is not installed
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo']);
        $aDepends[0] = ['name' => 'foo', 'version' => '1.0', 'enabled' => 0];
        $this->assertFalse((bool) $oManager->_checkDependenciesForInstallOrEnable('testPlugin', $aDepends, false));

        // Test 2 - fails because testPlugin depends although foo which is installed it is an earlier version
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo'] = 0;
        $aDepends[0] = ['name' => 'foo', 'version' => '1.0', 'enabled' => 0];
        $this->assertFalse((bool) $oManager->_checkDependenciesForInstallOrEnable('testPlugin', $aDepends, false));

        // Test 3 - success
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo'] = 0;
        $aDepends[0] = ['name' => 'foo', 'version' => '1.0', 'enabled' => 0];
        $this->assertTrue((bool) $oManager->_checkDependenciesForInstallOrEnable('test', $aDepends, false));

        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo']);
    }


    public function test_hasDependencies(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_loadDependencyArray',
        ]);
        $aDepends['foo']['isDependedOnBy'][0] = 'bar';
        $oManager->expects($this->exactly(3))->method('_loadDependencyArray')->willReturn($aDepends);

        // user wants to disable or uninstall plugin foo
        // foo needs to find out if other plugins rely on it being installed

        // Test 1 - no plugins are dependent on bar
        $this->assertFalse((bool) $oManager->_hasDependencies('bar'));

        // Test 2 - bar relies on foo being installed; bar is not installed
        $this->assertFalse((bool) $oManager->_hasDependencies('foo'));

        // Test 3 - bar relies on foo being installed; bar is actually installed
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['bar'] = 1;
        $this->assertTrue((bool) $oManager->_hasDependencies('foo', false));


        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['bar']);
    }

    private function createManagerWithEmptyMenus()
    {
        $manager = new OX_Plugin_ComponentGroupManager();
        $manager->aMenuObjects = [
            OA_ACCOUNT_ADMIN => new OA_Admin_Menu(),
            OA_ACCOUNT_MANAGER => new OA_Admin_Menu(),
        ];
        return $manager;
    }

    public function test_checkMenusValidatesEveryAccountAndReturnsFirstMenu(): void
    {
        $manager = $this->createManagerWithEmptyMenus();
        $menus = [
            OA_ACCOUNT_ADMIN => [['add' => 'test-admin', 'value' => 'Admin', 'link' => 'admin.php']],
            OA_ACCOUNT_MANAGER => [['add' => 'test-manager', 'value' => 'Manager', 'link' => 'manager.php']],
        ];

        $result = $manager->_checkMenus('testPlugin', $menus);

        $this->assertTrue($result === $manager->aMenuObjects[OA_ACCOUNT_ADMIN]);
        $this->assertInstanceOf(OA_Admin_Menu_Section::class, $manager->aMenuObjects[OA_ACCOUNT_ADMIN]->get('test-admin', false));
        $this->assertInstanceOf(OA_Admin_Menu_Section::class, $manager->aMenuObjects[OA_ACCOUNT_MANAGER]->get('test-manager', false));
    }

    public function test_checkMenusRejectsInvalidMenuForLaterAccount(): void
    {
        $manager = $this->createManagerWithEmptyMenus();
        $menus = [
            OA_ACCOUNT_ADMIN => [['add' => 'test-admin', 'value' => 'Admin', 'link' => 'admin.php']],
            OA_ACCOUNT_MANAGER => [[
                'addto' => 'missing-parent',
                'index' => 'test-manager',
                'value' => 'Manager',
                'link' => 'manager.php',
            ]],
        ];

        $this->assertFalse((bool) $manager->_checkMenus('testPlugin', $menus));
        $this->assertEquals(1, $manager->countErrors());
    }

    public function test_checkMenusSkipsCheckerMetadataBeforeAccountMenus(): void
    {
        $manager = $this->createManagerWithEmptyMenus();
        $menus = [
            'checkers' => [],
            OA_ACCOUNT_ADMIN => [['add' => 'test-admin', 'value' => 'Admin', 'link' => 'admin.php']],
            OA_ACCOUNT_MANAGER => [['add' => 'test-manager', 'value' => 'Manager', 'link' => 'manager.php']],
        ];

        $result = $manager->_checkMenus('testPlugin', $menus);

        $this->assertTrue($result === $manager->aMenuObjects[OA_ACCOUNT_ADMIN]);
        $this->assertInstanceOf(OA_Admin_Menu_Section::class, $manager->aMenuObjects[OA_ACCOUNT_ADMIN]->get('test-admin', false));
        $this->assertInstanceOf(OA_Admin_Menu_Section::class, $manager->aMenuObjects[OA_ACCOUNT_MANAGER]->get('test-manager', false));
        $this->assertFalse(isset($manager->aMenuObjects['checkers']));
    }

    public function test_checkMenusSetsTheIcons(): void
    {
        $manager = $this->createManagerWithEmptyMenus();
        $menus = [
            OA_ACCOUNT_ADMIN => [
                ['add' => 'test-top', 'value' => 'Top', 'link' => 'top.php'],
                ['index' => 'test-named', 'addto' => 'test-top', 'value' => 'Named', 'link' => 'named.php', 'icon' => 'calendar'],
                ['index' => 'test-image', 'addto' => 'test-top', 'value' => 'Image', 'link' => 'image.php', 'icon' => 'plugins/testPlugin/icon.svg'],
                ['index' => 'test-none', 'addto' => 'test-top', 'value' => 'None', 'link' => 'none.php'],
                ['replace' => 'test-none', 'icon' => 'report'],
            ],
            OA_ACCOUNT_MANAGER => [],
        ];

        $this->assertTrue((bool) $manager->_checkMenus('testPlugin', $menus));

        $oMenu = $manager->aMenuObjects[OA_ACCOUNT_ADMIN];
        $this->assertNull($oMenu->get('test-top', false)->getIcon());
        $this->assertSame('calendar', $oMenu->get('test-named', false)->getIcon());
        $this->assertSame('plugins/testPlugin/icon.svg', $oMenu->get('test-image', false)->getIcon());
        // Replacing a section can set its icon too
        $this->assertSame('report', $oMenu->get('test-none', false)->getIcon());
    }

    public function test_checkMenusWithoutAccountMenusReturnsTrue(): void
    {
        $manager = $this->createManagerWithEmptyMenus();

        $this->assertSame(true, $manager->_checkMenus('testPlugin'));
        $this->assertSame(true, $manager->_checkMenus('testPlugin', ['checkers' => []]));
        $this->assertFalse(isset($manager->aMenuObjects['checkers']));
    }

    public function test_registerSchema(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_createTables',
            '_dropTables',
            '_registerSchemaVersion',
            '_putDataObjects',
            '_cacheDataObjects',
            '_verifyDataObjects',
        ]);
        $oManager->expects($this->exactly(5))->method('_dropTables')->willReturn(true);

        // Test 1 - no tables to create
        $this->assertTrue((bool) $oManager->_registerSchema('test', ['mdb2schema' => false]));

        // Test 2 - failure to create tables
        $this->expectCalls($oManager, '_createTables', [[null, false], [null, true], [null, true], [null, true], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->_registerSchema('test', ['mdb2schema' => true]));
        $this->expectCalls($oManager, '_registerSchemaVersion', [[null, false], [null, true], [null, true], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->_registerSchema('test', ['mdb2schema' => true]));
        $this->expectCalls($oManager, '_putDataObjects', [[null, false], [null, true], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->_registerSchema('test', ['mdb2schema' => true]));
        $this->expectCalls($oManager, '_cacheDataObjects', [[null, false], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->_registerSchema('test', ['mdb2schema' => true]));
        $this->expectCalls($oManager, '_verifyDataObjects', [[null, false], [null, true]]);
        $this->assertFalse((bool) $oManager->_registerSchema('test', ['mdb2schema' => true]));
        $this->assertTrue((bool) $oManager->_registerSchema('test', ['mdb2schema' => true]));
    }

    public function test_unregisterSchema(): void
    {
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_dropTables',
            '_unregisterSchemaVersion',
            '_cacheDataObjects',
            '_removeDataObjects',
        ]);
        // Without the constructor the paths are empty: the real methods would
        // write and delete the schema files in the current folder
        $oManager->expects($this->once())->method('_cacheDataObjects')->willReturn([]);
        $oManager->expects($this->once())->method('_removeDataObjects')->willReturn(true);

        $this->assertTrue((bool) $oManager->_unregisterSchema('test', ['mdb2schema' => false]));

        $this->expectCalls($oManager, '_dropTables', [[null, false], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->_unregisterSchema('test', ['mdb2schema' => true]));
        $this->expectCalls($oManager, '_unregisterSchemaVersion', [[null, false], [null, true]]);
        $this->assertFalse((bool) $oManager->_unregisterSchema('test', ['mdb2schema' => true]));
        $this->assertTrue((bool) $oManager->_unregisterSchema('test', ['mdb2schema' => true]));
    }

    public function test_createTables(): void
    {
        $oTable = $this->createPartialMock(OA_DB_Table::class, [
            'init',
            'createTable',
            'dropAllTables',
        ]);
        $oTable->aDefinition = [
            'name' => 'testPlugin',
            'version' => 001,
            'tables' => ['testplugin_table' => []],
        ];
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
            '_dropTables',
            '_auditInit',
            '_auditSetKeys',
            '_auditStart',
        ]);

        $oManager->expects($this->exactly(3))->method('_instantiateClass')->willReturn($oTable);
        $oManager->expects($this->once())->method('_dropTables')->willReturn(true);

        $aSchema = ['mdb2schema' => 'foo'];

        // Test 1 - initialise schema fails
        $this->expectCalls($oTable, 'init', [[null, false], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->_createTables('test', $aSchema));
        $this->expectCalls($oTable, 'createTable', [[null, false], [null, true]]);
        $this->assertFalse((bool) $oManager->_createTables('test', $aSchema));
        $this->assertTrue((bool) $oManager->_createTables('test', $aSchema));
    }

    public function test_dropTables(): void
    {
        $oTable = $this->createPartialMock(OA_DB_Table::class, [
            'init',
            'dropTable',
        ]);
        $oTable->aDefinition = [
            'name' => 'testPlugin',
            'version' => 001,
            'tables' => ['testplugin_table' => []],
        ];
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
            '_auditInit',
            '_auditSetKeys',
            '_auditStart',
            '_tableExists',
        ]);

        $oManager->expects($this->exactly(4))->method('_instantiateClass')->willReturn($oTable);

        // Test 1 - initialise schema fails
        $this->expectCalls($oTable, 'init', [
            [null, false],
            [null, true],
            [null, true],
            [null, true],
        ]);

        $aSchema = ['mdb2schema' => 'foo'];

        $this->assertFalse((bool) $oManager->_dropTables('test', $aSchema));

        // Test 2 - table drop fails and table still exists
        $this->expectCalls($oTable, 'dropTable', [[null, false], [null, false], [null, true]]);
        $this->expectCalls($oManager, '_tableExists', [[null, true], [null, false]]);

        $this->assertFalse((bool) $oManager->_dropTables('test', $aSchema));

        // Test 3 - table drop fails because table did not exist, so thats ok :)

        $this->assertTrue((bool) $oManager->_dropTables('test', $aSchema));

        // Test 3 - success

        $this->assertTrue((bool) $oManager->_dropTables('test', $aSchema));
    }

    public function test_auditInit(): void
    {
        $oAuditor = $this->createPartialMock(OA_UpgradeAuditor::class, [
            'init',
        ]);
        $oAuditor->expects($this->exactly(1))->method('init')->willReturn(true);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_instantiateClass',
        ]);
        $oManager->expects($this->once())->method('_instantiateClass')->willReturn($oAuditor);

        $oManager->_auditInit();
        $this->assertInstanceOf($oAuditor::class, $oManager->oAuditor);

        $oManager->_auditInit();
    }

    public function test_canUpgradeComponentGroup(): void
    {
        $oUpgrade = $this->createPartialMock(OX_Plugin_UpgradeComponentGroup::class, [
            'canUpgrade',
        ]);
        $oUpgrade->expects($this->exactly(5))->method('canUpgrade');
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getOX_Plugin_UpgradeComponentGroup',
        ]);

        $oManager->method('_getOX_Plugin_UpgradeComponentGroup')->willReturn($oUpgrade);

        $aComponentGroup = ['name' => 'foo',
            'version' => '1.0.0',
        ];

        // Test 1 - can upgrade
        $oUpgrade->existing_installation_status = OA_STATUS_PLUGIN_CAN_UPGRADE;
        $this->assertTrue((bool) $oManager->_canUpgradeComponentGroup($aComponentGroup));
        $this->assertEquals(OA_STATUS_PLUGIN_CAN_UPGRADE, $aComponentGroup['status']);

        // Test 2 - current version, returns true as it is not technically a potential failure to upgrade
        $oUpgrade->existing_installation_status = OA_STATUS_PLUGIN_CURRENT_VERSION;
        $this->assertTrue((bool) $oManager->_canUpgradeComponentGroup($aComponentGroup));
        $this->assertEquals(OA_STATUS_PLUGIN_CURRENT_VERSION, $aComponentGroup['status']);

        // Test 3 - not installed, returns true as it is not technically a potential failure to upgrade
        $oUpgrade->existing_installation_status = OA_STATUS_PLUGIN_NOT_INSTALLED;
        $this->assertTrue((bool) $oManager->_canUpgradeComponentGroup($aComponentGroup));
        $this->assertEquals(OA_STATUS_PLUGIN_NOT_INSTALLED, $aComponentGroup['status']);

        // Test 4 - bad version (version lower than current or current version not obtained)
        $oUpgrade->existing_installation_status = OA_STATUS_PLUGIN_VERSION_FAILED;
        $this->assertFalse((bool) $oManager->_canUpgradeComponentGroup($aComponentGroup));
        $this->assertEquals(OA_STATUS_PLUGIN_VERSION_FAILED, $aComponentGroup['status']);

        // Test 5 - database integrity check failed
        $oUpgrade->existing_installation_status = OA_STATUS_PLUGIN_DBINTEG_FAILED;
        $this->assertFalse((bool) $oManager->_canUpgradeComponentGroup($aComponentGroup));
        $this->assertEquals(OA_STATUS_PLUGIN_DBINTEG_FAILED, $aComponentGroup['status']);
    }

    public function test_upgradeComponentGroup(): void
    {
        $oUpgrade = $this->createPartialMock(OX_Plugin_UpgradeComponentGroup::class, [
            'canUpgrade',
            'upgrade',
        ]);
        $oUpgrade->method('canUpgrade')->willReturn(true);
        $this->expectCalls($oUpgrade, 'upgrade', [[null, false], [null, true]]);
        $oManager = $this->createPartialMock(OX_Plugin_ComponentGroupManager::class, [
            '_getOX_Plugin_UpgradeComponentGroup',
        ]);

        $oManager->method('_getOX_Plugin_UpgradeComponentGroup')->willReturn($oUpgrade);

        $aComponentGroup = ['name' => 'foo',
            'version' => '1.0.0',
        ];

        $this->assertEquals(UPGRADE_ACTION_UPGRADE_FAILED, $oManager->upgradeComponentGroup($aComponentGroup));

        $this->assertEquals(UPGRADE_ACTION_UPGRADE_SUCCEEDED, $oManager->upgradeComponentGroup($aComponentGroup));
    }
}
