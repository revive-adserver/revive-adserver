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
// Required files

namespace RV\Tests\Integration\OX\Plugin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_PluginManager;
use OX_Extension;
use TestEnv;
use OA_Admin_Settings;
use OX_Plugin_UpgradeComponentGroup;

require_once LIB_PATH . '/Plugin/PluginManager.php';
require_once(LIB_PATH . '/Extension.php');
#[Group('plg')]
class PluginManagerMockTest extends TestCase
{
    public $testpathData = '/lib/OX/Plugin/tests/data/';
    public $testpathPackages = '/lib/OX/Plugin/tests/data/plugins/etc/';
    public $testpathPluginsAdmin = '/lib/OX/Plugin/tests/data/www/admin/plugins/';

    public function test_matchPackageFilename(): void
    {
        $oManager = new OX_PluginManager();
        $name = 'testPlugin';

        $file = 'testXPlugin.zip';
        $this->assertFalse((bool) $oManager->_matchPackageFilename($name, $file));

        $file = 'testPlugin.zip';
        $aResult = $oManager->_matchPackageFilename($name, $file);
        $this->assertEquals('testPlugin', $aResult['name']);
        $this->assertEquals('zip', $aResult['ext']);
        $this->assertEquals('', $aResult['version']);

        $file = 'testPlugin_0.0.1-beta-rc2.zip';
        $aResult = $oManager->_matchPackageFilename($name, $file);
        $this->assertEquals('testPlugin', $aResult['name']);
        $this->assertEquals('zip', $aResult['ext']);
        $this->assertEquals('0.0.1-beta-rc2', $aResult['version']);

        // Browser-renamed duplicate downloads should be accepted
        $file = 'testPlugin(1).zip';
        $aResult = $oManager->_matchPackageFilename($name, $file);
        $this->assertEquals('testPlugin(1)', $aResult['name']);
        $this->assertEquals('zip', $aResult['ext']);

        // Hyphenated suffixes should be accepted
        $file = 'testPlugin-v2.zip';
        $aResult = $oManager->_matchPackageFilename($name, $file);
        $this->assertEquals('testPlugin-v2', $aResult['name']);
        $this->assertEquals('zip', $aResult['ext']);

        // Name followed by word characters should still be rejected
        $file = 'testPluginEvil.zip';
        $this->assertFalse((bool) $oManager->_matchPackageFilename($name, $file));
    }

    public function test_getPathToPackages(): void
    {
        $oManager = new OX_PluginManager();
        $path = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $this->assertEquals($oManager->getPathToPackages(), MAX_PATH . $path);
    }

    public function test_Enabled(): void
    {
        $oManager = new OX_PluginManager();
        $GLOBALS['_MAX']['CONF']['plugins']['foo'] = 0;
        $this->assertFalse((bool) $oManager->isEnabled('foo'));
        $GLOBALS['_MAX']['CONF']['plugins']['foo'] = 1;
        $this->assertTrue((bool) $oManager->isEnabled('foo'));
        unset($GLOBALS['_MAX']['CONF']['plugins']['foo']);
    }

    public function test_unpackPlugin(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_unpack',
        ]);

        // Test 1 - package file not found
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testNonExistantPackage.xml',
            'name' => 'testParsePluginFull.xml',
        ];
        $this->assertFalse((bool) $oManager->unpackPlugin($aFile));

        // Test 2 - package unpack error
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testParsePluginFull.xml',
            'name' => 'testParsePluginFull.xml',
        ];
        $this->expectCalls($oManager, '_unpack', [[null, false], [null, true]]);
        $this->assertFalse((bool) $oManager->unpackPlugin($aFile));
        $this->assertTrue((bool) $oManager->unpackPlugin($aFile));
    }


    public function test_unpack(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_checkPackageContents',
            '_decompressFile',
        ]);

        // Test 1 - failed security check
        $this->expectCalls($oManager, '_checkPackageContents', [
            [null, false],
            [null, true],
            [null, true],
        ]);
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testBadZipFile.zip',
            'name' => 'testBadZipFile.zip',
        ];
        $this->assertFalse((bool) $oManager->_unpack($aFile));

        // Test 2 - failed to decompress zip file
        $this->expectCalls($oManager, '_decompressFile', [
            [null, false],
            [null, true],
        ]);
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testBadZipFile.zip',
            'name' => 'testBadZipFile.zip',
        ];
        $this->assertFalse((bool) $oManager->_unpack($aFile));

        // Test 3 - decompressed zip file success
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testGoodZipFile.zip',
            'name' => 'testGoodZipFile.zip',
        ];
        $this->assertEquals('testGoodZipFile', $oManager->_unpack($aFile));

        // Test 4 - no extension
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testUnkownFormat',
            'name' => 'testUnkownFormat',
        ];
        $this->assertFalse((bool) $oManager->_unpack($aFile));

        // Test 5 - unknown file format
        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testUnkownFormat.abc',
            'name' => 'testUnkownFormat.abc',
        ];
        $this->assertFalse((bool) $oManager->_unpack($aFile));

        // Test 6 - xml file format



    }

    public function test_installPackage(): void
    {
        $oExtension = $this->createPartialMock(OX_Extension::class, [
        ]);
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_instantiateClass',
            'unpackPlugin',
            '_installComponentGroups',
            '_registerPackage',
            '_uninstallComponentGroups',
            '_auditInit',
            '_auditSetKeys',
            '_auditStart',
            '_auditUpdate',
            '_auditSetID',
            'enablePackage',
        ]);

        $oManager->method('_auditStart')->willReturn(true);
        $oManager->method('_uninstallComponentGroups')->willReturn(true);

        $oManager->expects($this->once())->method('_instantiateClass')->willReturn($oExtension);

        $oManager->expects($this->never())->method('enablePackage')->willReturn(true);

        // Test 1 - package unpack error
        $this->expectCalls($oManager, 'unpackPlugin', [
            [null, false],
            [null, true],
            [null, true],
            [null, true],
        ]);

        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testParsePluginFull.xml',
            'name' => 'testParsePluginFull.xml',
        ];
        $this->assertFalse((bool) $oManager->installPackage($aFile));

        // Test 2 - plugin installation error
        $this->expectCalls($oManager, '_installComponentGroups', [
            [null, false],
            [null, true],
            [null, true],
        ]);

        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testParsePluginFull.xml',
            'name' => 'testParsePluginFull.xml',
        ];
        $this->assertFalse((bool) $oManager->installPackage($aFile));

        // Test 3 - register settings error
        $this->expectCalls($oManager, '_registerPackage', [
            [null, false],
            [null, true],
        ]);

        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testParsePluginFull.xml',
            'name' => 'testParsePluginFull.xml',
        ];
        $this->assertFalse((bool) $oManager->installPackage($aFile));

        // Test 4 - success

        $aFile = ['tmp_name' => MAX_PATH . $this->testpathData . 'testParsePluginFull.xml',
            'name' => 'testParsePluginFull.xml',
        ];
        // Disable auto-enable for this one (brings enablePackage call count down to 2
        $GLOBALS['_MAX']['CONF']['pluginSettings']['enableOnInstall'] = false;
        $this->assertTrue((bool) $oManager->installPackage($aFile));

        TestEnv::restoreConfig();
    }

    public function test_uninstallPackage(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_parsePackage',
            '_parseComponentGroups',
            '_hasDependencies',
            '_uninstallComponentGroups',
            'disablePackage',
            '_unregisterPackage',
            '_removeFiles',
            '_auditInit',
            '_auditSetKeys',
            '_auditStart',
            '_auditUpdate',
            '_auditSetID',
        ]);
        $oManager->expects($this->exactly(3))->method('disablePackage');
        $oManager->method('_auditStart')->willReturn(true);
        $oManager->aParse['package'] = ['name' => 'foo'];
        $oManager->aParse['plugins'][0] = ['name' => 'bar'];

        // Test 1 - package file parse error
        $this->expectCalls($oManager, '_parsePackage', [[null, false], [null, true], [null, true], [null, true], [null, true], [null, true]]);

        $this->assertFalse((bool) $oManager->uninstallPackage('test'));
        $this->expectCalls($oManager, '_parseComponentGroups', [[null, false], [null, true], [null, true], [null, true], [null, true]]);

        $this->assertFalse((bool) $oManager->uninstallPackage('test'));
        $this->expectCalls($oManager, '_hasDependencies', [[null, true], [null, false], [null, false], [null, false]]);

        $this->assertFalse((bool) $oManager->uninstallPackage('test'));
        $this->expectCalls($oManager, '_uninstallComponentGroups', [[null, false], [null, true], [null, true]]);

        $this->assertFalse((bool) $oManager->uninstallPackage('test'));
        $this->expectCalls($oManager, '_unregisterPackage', [[null, false], [null, true]]);

        $this->assertFalse((bool) $oManager->uninstallPackage('test'));
        $this->expectCalls($oManager, '_removeFiles', [[null, true]]);

        $this->assertTrue((bool) $oManager->uninstallPackage('test'));
    }

    public function test_enablePackage(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_parsePackage',
            '_parseComponentGroups',
            '_runExtensionTasks',
            'enableComponentGroup',
            '_setPackage',
            'disablePackage',
        ]);
        $oManager->expects($this->exactly(3))->method('disablePackage');
        $oManager->method('_parseComponentGroups')->willReturn(true);
        $oManager->aParse['package']['name'] = 'test';
        $oManager->aParse['package']['install']['contents'] = [['name' => 'test1'], ['name' => 'test2']];

        // Test 1 - plugin file parse error
        $this->expectCalls($oManager, '_parsePackage', [[null, false], [null, true], [null, true], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->enablePackage('test', true));
        $this->expectCalls($oManager, 'enableComponentGroup', [[null, false], [null, true], [null, false], [null, true], [null, true], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->enablePackage('test', true));
        $this->assertFalse((bool) $oManager->enablePackage('test', true));
        $this->expectCalls($oManager, '_setPackage', [[null, false], [null, true]]);
        $this->assertFalse((bool) $oManager->enablePackage('test', true));
        $this->assertTrue((bool) $oManager->enablePackage('test', true));

    }

    public function test_disablePackage(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_parsePackage',
            'disableComponentGroup',
            '_parseComponentGroups',
            '_runExtensionTasks',
            '_setPackage',
        ]);
        $oManager->method('_parseComponentGroups')->willReturn(true);
        $oManager->aParse['package']['name'] = 'test';
        $oManager->aParse['package']['install']['contents'] = [['name' => 'test1'], ['name' => 'test2']];

        // Test 1 - plugin file parse error
        $this->expectCalls($oManager, '_parsePackage', [[null, false], [null, true], [null, true], [null, true], [null, true]]);
        $this->assertFalse((bool) $oManager->disablePackage('test'));
        $this->expectCalls($oManager, 'disableComponentGroup', [[null, false], [null, true], [null, false], [null, true], [null, true], [null, true], [null, true]]);

        $this->assertFalse((bool) $oManager->disablePackage('test'));

        $this->assertFalse((bool) $oManager->disablePackage('test'));
        $this->expectCalls($oManager, '_setPackage', [[null, false], [null, true]]);

        $this->assertFalse((bool) $oManager->disablePackage('test'));

        $this->assertTrue((bool) $oManager->disablePackage('test'));
    }

    public function test_parseComponentGroups(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            'getFilePathToXMLInstall',
            'parseXML',
        ]);

        // Test 1 - no plugins to parse
        $aContents = [];
        $this->assertFalse((bool) $oManager->_parseComponentGroups($aContents));

        // Test 2 - plugin file does not exist error
        $aContents[]['name'] = 'testDepends';
        $this->expectCalls($oManager, 'getFilePathToXMLInstall', [
            [null, MAX_PATH . $this->testpathPackages . 'testDepends/foo.xml'],
            [null, MAX_PATH . $this->testpathPackages . 'testDepends/testDepends.xml'],
            [null, MAX_PATH . $this->testpathPackages . 'testPlugin/testPlugin.xml'],
            [null, MAX_PATH . $this->testpathPackages . 'testDepends/testDepends.xml'],
            [null, MAX_PATH . $this->testpathPackages . 'testPlugin/testPlugin.xml'],
            [null, MAX_PATH . $this->testpathPackages . 'testDepends/testDepends.xml'],
        ]);

        $this->assertFalse((bool) $oManager->_parseComponentGroups($aContents));

        // Test 3 - first plugin parse error
        $aContents = [];
        $aContents[]['name'] = 'testDepends';
        $this->expectCalls($oManager, 'parseXML', [
            [null, false],
            [null, [
                'extends' => 'foobar',
            ]],
            [null, false],
            [null, [
                'name' => 'testPlugin',
                'extends' => 'foobar',
            ]],
            [null, [
                'name' => 'testDepends',
                'extends' => 'foobar',
            ]],
        ]);

        $this->assertFalse((bool) $oManager->_parseComponentGroups($aContents));

        // Test 4 - second plugin parse error
        $aContents = [];
        $aContents[]['name'] = 'testPlugin';
        $aContents[]['name'] = 'testDepends';

        $this->assertFalse((bool) $oManager->_parseComponentGroups($aContents));

        // Test 5 - success
        $aContents = [];
        $aContents[]['name'] = 'testPlugin';
        $aContents[]['name'] = 'testDepends';

        $result = $oManager->_parseComponentGroups($aContents);
        $this->assertTrue((bool) $result);
        $this->assertEquals(2, count($oManager->aParse['plugins']));
        $this->assertEquals('testPlugin', $oManager->aParse['plugins'][0]['name']);
        $this->assertEquals('testDepends', $oManager->aParse['plugins'][1]['name']);

    }

    public function test_installComponentGroups(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            'installComponentGroup',
            '_auditInit',
            '_auditSetKeys',
            '_auditStart',
            '_auditUpdate',
            '_auditSetID',
        ]);
        $oManager->method('_auditStart')->willReturn(true);

        // Test 1 - no plugins to install
        $aPlugins = [];
        $this->assertFalse((bool) $oManager->_installComponentGroups($aPlugins));

        // Test 2 - first plugin install error
        $aPlugins = [];
        $aPlugins[]['name'] = 'testPlugin';
        $aPlugins[]['name'] = 'testDepends';
        $this->expectCalls($oManager, 'installComponentGroup', [[null, false], [null, true], [null, false], [null, true], [null, true]]);

        $this->assertFalse((bool) $oManager->_installComponentGroups($aPlugins));

        $this->assertFalse((bool) $oManager->_installComponentGroups($aPlugins));

        $this->assertTrue((bool) $oManager->_installComponentGroups($aPlugins));
    }

    public function test_uninstallComponentGroups(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            'uninstallComponentGroup',
            '_auditInit',
            '_auditSetKeys',
            '_auditStart',
            '_auditUpdate',
            '_auditSetID',
        ]);
        $this->expectCalls($oManager, '_auditStart', [[null, 101], [null, 102], [null, 103], [null, 104], [null, 105]]);
        $this->expectCalls($oManager, '_auditUpdate', array_map(
            static fn($auditId) => [[[
                'description' => 'PLUGIN UNINSTALL COMPLETE',
                'action' => UPGRADE_ACTION_UNINSTALL_SUCCEEDED,
                'id' => $auditId,
            ]]],
            [102, 104, 105],
        ));

        // Test 1 - no plugins to uninstall
        $aPlugins = [];
        $this->assertFalse((bool) $oManager->_uninstallComponentGroups($aPlugins));

        // Test 2 - first plugin uninstall error
        $aPlugins = [];
        $aPlugins[]['name'] = 'testPlugin';
        $aPlugins[]['name'] = 'testDepends';
        $this->expectCalls($oManager, 'uninstallComponentGroup', [[null, false], [null, true], [null, false], [null, true], [null, true]]);

        $this->assertFalse((bool) $oManager->_uninstallComponentGroups($aPlugins));

        $this->assertFalse((bool) $oManager->_uninstallComponentGroups($aPlugins));

        $this->assertTrue((bool) $oManager->_uninstallComponentGroups($aPlugins));
    }

    public function test_setPackage(): void
    {
        $oConfig = $this->createPartialMock(OA_Admin_Settings::class, [
            'settingChange',
            'writeConfigChange',
        ]);
        $oConfig->expects($this->exactly(2))->method('settingChange')->willReturn(true);
        $this->expectCalls($oConfig, 'writeConfigChange', [[null, true], [null, false]]);
        $oManager = $this->createPartialMock(OX_PluginManager::class, ['_instantiateClass']);
        $oManager->expects($this->exactly(2))->method('_instantiateClass')->willReturn($oConfig);

        $this->assertTrue((bool) $oManager->_setPackage('test', 0));
        $this->assertFalse((bool) $oManager->_setPackage('test', 1));
    }

    public function test_parsePackage(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, ['getPathToPackages', 'parseXML']);
        $oManager->method('getPathToPackages')->willReturn(MAX_PATH . $this->testpathPackages . 'testPlugin/');
        // Test 1 - file not found
        $this->assertFalse((bool) $oManager->_parsePackage('foo'));

        // Test 2 - package parse error
        $aPackage['install']['contents'] = [0 => 'foo', 1 => 'bar'];
        $this->expectCalls($oManager, 'parseXML', [
            [null, false],
            [null, $aPackage],
        ]);

        $this->assertFalse((bool) $oManager->_parsePackage('testPlugin'));

        // Test 3 - success

        $result = $oManager->_parsePackage('testPlugin');
        $this->assertTrue((bool) $result, 'array');
        $this->assertTrue(isset($oManager->aParse['package']['install']['contents']));
        $this->assertEquals(2, count($oManager->aParse['package']['install']['contents']));
        $this->assertEquals('foo', $oManager->aParse['package']['install']['contents'][0]);
        $this->assertEquals('bar', $oManager->aParse['package']['install']['contents'][1]);

    }

    public function test_registerPackage(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, ['disablePackage']);

        // Test 1 - fail
        $this->expectCalls($oManager, 'disablePackage', [
            [null, false],
            [null, true],
        ]);
        $this->assertFalse((bool) $oManager->_registerPackage('foo'));

        // Test 2 - success
        $result = $oManager->_registerPackage('foo');

    }

    public function _unregisterPackage($name)
    {
        $oConfig = $this->createPartialMock(OA_Admin_Settings::class, ['writeConfigChange']);
        $this->expectCalls($oConfig, 'writeConfigChange', [[null, true], [null, false]]);
        $oManager = $this->createPartialMock(OX_PluginManager::class, ['_instantiateClass']);
        $oManager->expects($this->exactly(2))->method('_instantiateClass')->willReturn($oConfig);

        $this->assertTrue((bool) $oManager->_setPackage('test', 0));
        $this->assertFalse((bool) $oManager->_setPackage('test', 1));
    }

    public function test_getPackagesList(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, ['getPackageInfo']);
        $this->expectCalls($oManager, 'getPackageInfo', [[null, ['stuff' => 'bar']], [null, ['stuff' => 'foo']]]);

        $GLOBALS['_MAX']['CONF']['plugins'] = ['foo' => 1, 'bar' => 0];

        $result = $oManager->getPackagesList();
        $this->assertIsArray($result);
        $this->assertEquals(2, count($result));
        $this->assertEquals(1, $result['foo']['enabled']);
        $this->assertEquals(0, $result['bar']['enabled']);
        $this->assertEquals('foo', $result['foo']['stuff']);
        $this->assertEquals('bar', $result['bar']['stuff']);
    }

    public function test_getPackageInfo(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_parsePackage',
            'disablePackage',
            'getComponentGroupInfo',
        ]);
        $oManager->__construct();
        $oManager->pathPackages = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];

        // Test 1 - parse failure
        $this->expectCalls($oManager, '_parsePackage', [
            [null, false],
            [null, true],
        ]);
        $oManager->expects($this->never())->method('disablePackage');
        $this->assertFalse((bool) $oManager->getPackageInfo('test'));

        // Test 2 -
        $oManager->aParse['package']['name'] = 'test';
        $oManager->aParse['package']['install']['files'] = [0 => ['name' => 'test.readme.txt', 'path' => '{PATHPLUGINS}'],
            1 => ['name' => 'test.uninstall.txt', 'path' => '{PATHPLUGINS}']];
        $oManager->aParse['package']['install']['contents'] = [0 => ['name' => 'foo'], 1 => ['name' => 'bar']];
        $aFoo = ['name' => 'foo', 'version' => '1', 'enabled' => 1, 'installed' => 1, 'package' => 'test'];
        $aBar = ['name' => 'bar', 'version' => '2', 'enabled' => 0, 'installed' => 1, 'package' => 'test'];
        $this->expectCalls($oManager, 'getComponentGroupInfo', [
            [null, $aFoo],
            [null, $aBar],
        ]);
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['foo'] = 1;
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['bar'] = 0;

        $result = $oManager->getPackageInfo('test');

        $this->assertIsArray($result);
        $this->assertEquals(5, count($result));
        $this->assertEquals('test', $result['name']);

        $this->assertEquals('foo', $result['contents'][0]['name']);
        $this->assertTrue((bool) $result['contents'][0]['enabled'], 'enabled');
        $this->assertTrue((bool) $result['contents'][0]['installed'], 'installed');
        $this->assertEquals('test', $result['contents'][0]['package']);
        $this->assertEquals('1', $result['contents'][0]['version']);

        $this->assertEquals('bar', $result['contents'][1]['name']);
        $this->assertFalse((bool) $result['contents'][1]['enabled']);
        $this->assertTrue((bool) $result['contents'][1]['installed']);
        $this->assertEquals('test', $result['contents'][1]['package']);
        $this->assertEquals('2', $result['contents'][1]['version']);

        $this->assertEquals(MAX_PATH . $oManager->pathPackages . 'test.readme.txt', $result['readme']);
        $this->assertEquals(MAX_PATH . $oManager->pathPackages . 'test.uninstall.txt', $result['uninstallReadme']);

        // Plugins are not disabled automatically anymore, otherwise plugins
        // might be left all disabled after an upgrade.

    }

    public function test_canUpgradeComponentGroups(): void
    {
        $oUpgrade = $this->createPartialMock(OX_Plugin_UpgradeComponentGroup::class, [
            'canUpgrade',
            'getErrors',
            'getMessages',
        ]);
        $oUpgrade->method('canUpgrade')->willReturn(true);
        $oUpgrade->method('getErrors')->willReturn([]);
        $oUpgrade->method('getMessages')->willReturn([]);
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_getOX_Plugin_UpgradeComponentGroup',
            '_canUpgradeComponentGroup',
        ]);
        $oManager->method('_getOX_Plugin_UpgradeComponentGroup')->willReturn($oUpgrade);

        // Test 1 - fail (no plugin definitions provided)
        $aPluginsNew = [];
        $aPluginsOld = [];
        $this->assertFalse((bool) $oManager->_canUpgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 2 - fail
        $aPluginsOld[0] = ['name' => 'foo',
        ];
        $aPluginsNew[0] = ['name' => 'foo',
        ];
        $this->expectCalls($oManager, '_canUpgradeComponentGroup', [
            [null, false],
            [null, true],
            [null, true],
        ]);
        $this->assertFalse((bool) $oManager->_canUpgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 3 - success
        $aPluginsOld[0] = ['name' => 'foo',
        ];
        $aPluginsNew[0] = ['name' => 'foo',
        ];
        $this->assertTrue((bool) $oManager->_canUpgradeComponentGroups($aPluginsNew, $aPluginsOld));
        $this->assertEquals(0, count($aPluginsOld));

        // Test 3 - success but and old plugin needs deletion
        // the array of old plugins should be reduced to those which require deletion only
        $aPluginsOld[0] = ['name' => 'foo',
        ];
        $aPluginsOld[1] = ['name' => 'bar',
        ];
        $aPluginsNew[0] = ['name' => 'foo',
        ];
        $this->assertTrue((bool) $oManager->_canUpgradeComponentGroups($aPluginsNew, $aPluginsOld));
        $this->assertEquals(1, count($aPluginsOld));
        $this->assertEquals('bar', $aPluginsOld[1]['name']);

    }


    public function testRetainedGroupsAreNotUninstalledWhenOrderChanges(): void
    {
        $manager = $this->createPartialMock(OX_PluginManager::class, [
            '_canUpgradeComponentGroup', '_uninstallComponentGroups',
        ]);
        $manager->method('_canUpgradeComponentGroup')->willReturn(true);
        $this->expectCalls($manager, '_uninstallComponentGroups', [[[[0 => ['name' => 'removed']]], true]]);

        $old = [['name' => 'removed'], ['name' => 'retained']];
        $new = [['name' => 'retained']];
        $this->assertTrue((bool) $manager->_canUpgradeComponentGroups($new, $old));
        $this->assertEquals([0 => ['name' => 'removed']], $old);
        $this->assertTrue((bool) $manager->_upgradeComponentGroups($new, $old));

        $old = [['name' => 'first'], ['name' => 'second']];
        $new = [['name' => 'second'], ['name' => 'first']];
        $this->assertTrue((bool) $manager->_canUpgradeComponentGroups($new, $old));
        $this->assertEquals([], $old);
        $this->assertTrue((bool) $manager->_upgradeComponentGroups($new, $old));

        $old = [4 => ['name' => 'first'], 8 => ['name' => 'second']];
        $new = [2 => ['name' => 'second'], 7 => ['name' => 'first']];
        $this->assertTrue((bool) $manager->_canUpgradeComponentGroups($new, $old));
        $this->assertEquals([], $old);
        $this->assertTrue((bool) $manager->_upgradeComponentGroups($new, $old));
    }

    public function test_upgradeComponentGroups(): void
    {
        $oManager = $this->createPartialMock(OX_PluginManager::class, [
            '_instantiateClass',
            '_canUpgradeComponentGroups',
            'upgradeComponentGroup',
            '_logMessage',
            '_logError',
            '_cacheDependencies',
            '_installComponentGroups',
            '_uninstallComponentGroups',
        ]);
        $oManager->method('_canUpgradeComponentGroups')->willReturn(true);

        // Test 1 - upgrade failed
        $aPluginsNew[0] = ['name' => 'foo',
            'status' => OA_STATUS_PLUGIN_CAN_UPGRADE,
        ];
        $this->expectCalls($oManager, 'upgradeComponentGroup', [
            [null, false],
            [null, true],
        ]);
        $this->assertFalse((bool) $oManager->_upgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 2 - upgrade succeeded
        $aPluginsNew[0] = ['name' => 'foo',
            'status' => OA_STATUS_PLUGIN_CAN_UPGRADE,
        ];
        $this->assertTrue((bool) $oManager->_upgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 3 - a plugin requires installation but fails
        $aPluginsNew[0] = ['name' => 'foo',
            'status' => OA_STATUS_PLUGIN_NOT_INSTALLED,
        ];
        $this->expectCalls($oManager, '_installComponentGroups', [
            [null, false],
            [null, true],
        ]);
        $this->assertFalse((bool) $oManager->_upgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 4 - a plugin requires installation and succeeds
        $aPluginsNew[0] = ['name' => 'foo',
            'status' => OA_STATUS_PLUGIN_NOT_INSTALLED,
        ];
        $this->assertTrue((bool) $oManager->_upgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 5 - an old plugin needs deletion and fails
        $aPluginsNew = [];
        $aPluginsOld[0] = ['name' => 'bar',
        ];
        $this->expectCalls($oManager, '_uninstallComponentGroups', [
            [null, false],
            [null, true],
        ]);
        $this->assertFalse((bool) $oManager->_upgradeComponentGroups($aPluginsNew, $aPluginsOld));

        // Test 6 - an old plugin needs deletion and succeeds
        $aPluginsNew = [];
        $aPluginsOld[0] = ['name' => 'bar',
        ];
        $this->assertTrue((bool) $oManager->_upgradeComponentGroups($aPluginsNew, $aPluginsOld));


    }

}
