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

use DataObjects_Testplugin_table;
use OA_Dal;
use OA_DB_Table;
use OX_PluginManager;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use TestEnv;
use ZipArchive;

require_once LIB_PATH . '/Plugin/PluginManager.php';
/**
 * A class for testing the Test_OX_PluginManager class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class PluginManagerTest extends TestCase
{
    public $testpathData = '/lib/OX/Plugin/tests/data/';
    public $testpathPackages = '/lib/OX/Plugin/tests/data/plugins/etc/';
    public $testpathPluginsAdmin = '/lib/OX/Plugin/tests/data/www/admin/plugins/';
    public $testpathPlugins = '/lib/OX/Plugin/tests/data/plugins/';
    public $testpathDataObjects = '/var/';


    protected function setUp(): void
    {
        // try to clean up in case of previous failure
        $oPkgMgr = new OX_PluginManager();
        $oPkgMgr->uninstallPackage('testPluginPackage');
        unset($GLOBALS['_MAX']['CONF']['plugins']['testPluginPackage']);
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']);
    }

    protected function tearDown(): void
    {
        TestEnv::clearMenuCache();
    }

    public function test_checkPackageContents(): void
    {
        $oPackageManager = new OX_PluginManager();

        /*
        define('OX_PLUGIN_ERROR_PACKAGE_DEFINITION_NOT_FOUND'   ,   -1);
        define('OX_PLUGIN_ERROR_PACKAGE_EXTRACT_FAILED'         ,   -2);
        define('OX_PLUGIN_ERROR_PACKAGE_PARSE_FAILED'           ,   -3);
        define('OX_PLUGIN_ERROR_PACKAGE_VERSION_NOT_FOUND'      ,   -4);
        define('OX_PLUGIN_ERROR_PLUGIN_DEFINITION_MISSING'      ,   -5);
        define('OX_PLUGIN_ERROR_PACKAGE_CONTENTS_MISMATCH'      ,   -6);
        define('OX_PLUGIN_ERROR_PLUGIN_EXTRACT_FAILED'          ,   -7);
        define('OX_PLUGIN_ERROR_PLUGIN_PARSE_FAILED'            ,   -8);
        define('OX_PLUGIN_ERROR_FILE_COUNT_MISMATCH'            ,   -9);
        define('OX_PLUGIN_ERROR_ILLEGAL_FILE'                   ,   -10);
        define('OX_PLUGIN_ERROR_PLUGIN_DECLARATION_MISMATCH'    ,   -11);
        */

        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipBad_FileIllegal/testPluginPackage.zip');
        $this->assertFalse((bool) $result);
        $this->assertEquals(OX_PLUGIN_ERROR_ILLEGAL_FILE, $oPackageManager->errcode);

        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipBad_FileExtra/testPluginPackage.zip');
        $this->assertFalse((bool) $result);
        $this->assertEquals(OX_PLUGIN_ERROR_FILE_COUNT_MISMATCH, $oPackageManager->errcode);

        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipBad_FileMisnamed/testPluginPackage.zip');
        $this->assertFalse((bool) $result);
        $this->assertEquals(OX_PLUGIN_ERROR_PLUGIN_DECLARATION_MISMATCH, $oPackageManager->errcode);

        $GLOBALS['_MAX']['CONF']['plugins']['testPluginPackage'] = 1;
        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipGood/testPluginPackage.zip');
        $this->assertFalse((bool) $result);
        $this->assertEquals(OX_PLUGIN_ERROR_PACKAGE_NAME_EXISTS, $oPackageManager->errcode);

        unset($GLOBALS['_MAX']['CONF']['plugins']['testPluginPackage']);
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin'] = 1;
        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipGood/testPluginPackage.zip');
        $this->assertFalse((bool) $result);
        $this->assertEquals(OX_PLUGIN_ERROR_PLUGIN_NAME_EXISTS, $oPackageManager->errcode);

        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']);
        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipGood/testPluginPackage.zip');
        $this->assertTrue((bool) $result);
        $this->assertEquals(2, count($oPackageManager->aParse));
        $this->assertTrue(isset($oPackageManager->aParse['package']));
        $this->assertTrue(isset($oPackageManager->aParse['plugins']));
        $this->assertEquals(1, count($oPackageManager->aParse['plugins']));
        $this->assertEquals(OX_PLUGIN_ERROR_PACKAGE_OK, $oPackageManager->errcode);

        $result = $oPackageManager->_checkPackageContents('testPluginPackage.xml', MAX_PATH . $this->testpathData . 'zipGoodTrans/testPluginPackage.zip');
        $this->assertTrue((bool) $result);
        $this->assertEquals(2, count($oPackageManager->aParse));
        $this->assertTrue(isset($oPackageManager->aParse['package']));
        $this->assertTrue(isset($oPackageManager->aParse['plugins']));
        $this->assertEquals(1, count($oPackageManager->aParse['plugins']));
        $this->assertEquals(OX_PLUGIN_ERROR_PACKAGE_OK, $oPackageManager->errcode);
    }

    public function test_decompressFile(): void
    {
        @unlink(MAX_PATH . '/var/ziptest/foo.xml');
        @unlink(MAX_PATH . '/var/ziptest/etc/bar.xml');
        @rmdir(MAX_PATH . '/var/ziptest/etc');
        @rmdir(MAX_PATH . '/var/ziptest');

        $oPackageManager = new OX_PluginManager();
        $oPackageManager->pathPackages = $this->testpathPackages;

        $wrongPath = DIRECTORY_SEPARATOR == '/' ? '/foo' : 'ABC:\Foo';

        // Test fails as root
        if (function_exists('posix_getuid') && 0 !== posix_getuid()) {
            $oPackageManager->aErrors = [];
            $this->assertFalse((bool) $oPackageManager->_decompressFile(MAX_PATH . $this->testpathData . 'ziptest.zip', $wrongPath));
            $this->assertEquals(3, count($oPackageManager->aErrors));
        }

        $oPackageManager->aErrors = [];
        $this->assertEquals(3, count($oPackageManager->_decompressFile(MAX_PATH . $this->testpathData . 'ziptest.zip', MAX_PATH . '/var/')));
        $this->assertEquals(0, count($oPackageManager->aErrors));
        $this->assertTrue(file_exists(MAX_PATH . '/var/ziptest/foo.xml'));
        $this->assertTrue(file_exists(MAX_PATH . '/var/ziptest/etc/bar.xml'));

        @unlink(MAX_PATH . '/var/ziptest/foo.xml');
        @unlink(MAX_PATH . '/var/ziptest/etc/bar.xml');
        @rmdir(MAX_PATH . '/var/ziptest/etc');
        @rmdir(MAX_PATH . '/var/ziptest');
    }

    public function test_installPackage(): void
    {
        $oPkgMgr = new OX_PluginManager();
        $file = MAX_PATH . $this->testpathData . 'zipInstallTest/testPluginPackage.zip';

        $oPkgMgr->clearErrors();

        //install
        $result = $oPkgMgr->installPackage(['tmp_name' => $file, 'name' => 'testPluginPackage.zip']);
        $this->assertTrue((bool) $result, 'installPackage() failed: ' . implode("\n", $oPkgMgr->aErrors));
        if (count($oPkgMgr->aErrors)) {
            foreach ($oPkgMgr->aErrors as $error) {
                $this->fail($error);
            }
        }
        $path = MAX_PATH . $oPkgMgr->pathPluginsAdmin . 'testPlugin/';
        $this->assertTrue(file_exists($path . 'templates/testPlugin.html'));
        $this->assertTrue(file_exists($path . 'images/testPlugin1.jpg'));
        $this->assertTrue(file_exists($path . 'images/testPlugin2.jpg'));
        $this->assertTrue(file_exists($path . 'testPlugin-common.php'));
        $this->assertTrue(file_exists($path . 'testPlugin-index.php'));
        $this->assertTrue(file_exists($path . 'testPlugin-page.php'));

        $path = MAX_PATH . $oPkgMgr->pathPlugins . 'etc/testPlugin/_lang/';
        $this->assertTrue(file_exists($path . 'it.mo'));
        $this->assertTrue(file_exists($path . 'po/it.po'));

        $this->assertTrue(isset($GLOBALS['_MAX']['CONF']['plugins']['testPluginPackage']));
        $this->assertTrue(isset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']));

        $this->assertTrue(isset($GLOBALS['_MAX']['CONF']['testPlugin']));
        $this->assertTrue(isset($GLOBALS['_MAX']['CONF']['testPlugin']['setting1']));
        $this->assertTrue(isset($GLOBALS['_MAX']['CONF']['testPlugin']['setting2']));
        $this->assertTrue(isset($GLOBALS['_MAX']['CONF']['testPlugin']['setting3']));

        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'tables_testplugin';
        $doAppVar->find(true);
        $this->assertEquals('001', $doAppVar->value);
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'testPlugin_version';
        $doAppVar->find(true);
        $this->assertEquals('0.0.1', $doAppVar->value);

        $doPrefs = OA_Dal::factoryDO('preferences');
        $doPrefs->preference_name = 'testPlugin_preference1';
        $doPrefs->find(true);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $doPrefs->account_type);
        $doPrefs = OA_Dal::factoryDO('preferences');
        $doPrefs->preference_name = 'testPlugin_preference2';
        $doPrefs->find(true);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $doPrefs->account_type);

        $aTables = OA_DB_Table::listOATablesCaseSensitive('testPlugin_table');
        $this->assertIsArray($aTables);
        $doTestPluginTable = OA_Dal::factoryDO('testPlugin_table');
        $this->assertInstanceOf(DataObjects_Testplugin_table::class, $doTestPluginTable);
        $this->assertEquals(1, $id = $doTestPluginTable->insert());
        $this->assertTrue((bool) $doTestPluginTable->delete());

        // try reinstalling
        $this->assertFalse((bool) $oPkgMgr->installPackage(['tmp_name' => $file, 'name' => 'testPluginPackage.zip']));
        $this->assertEquals("Plugin with this name is already installed testPluginPackage", $oPkgMgr->aErrors[0]);

        //uninstall
        $oPkgMgr->clearErrors();
        $this->assertTrue((bool) $oPkgMgr->uninstallPackage('testPluginPackage'));
        if (count($oPkgMgr->aErrors)) {
            foreach ($oPkgMgr->aErrors as $error) {
                $this->fail($error);
            }
        }
        $path = MAX_PATH . $oPkgMgr->pathPluginsAdmin . 'testPlugin/';
        $this->assertFalse(file_exists($path . 'templates/testPlugin.html'));
        $this->assertFalse(file_exists($path . 'images/testPlugin1.jpg'));
        $this->assertFalse(file_exists($path . 'images/testPlugin2.jpg'));
        $this->assertFalse(file_exists($path . 'testPlugin-common.php'));
        $this->assertFalse(file_exists($path . 'testPlugin-index.php'));
        $this->assertFalse(file_exists($path . 'testPlugin-page.php'));

        // The translations, which the definition doesn't list
        $path = MAX_PATH . $oPkgMgr->pathPlugins . 'etc/testPlugin/';
        $this->assertFalse(file_exists($path . '_lang/it.mo'));
        $this->assertFalse(file_exists($path . '_lang/po/it.po'));
        $this->assertFalse(file_exists($path));

        $this->assertFalse(isset($GLOBALS['_MAX']['CONF']['plugins']['testPluginPackage']));
        $this->assertFalse(isset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin']));

        $this->assertFalse(isset($GLOBALS['_MAX']['CONF']['testPlugin']));
        $this->assertFalse(isset($GLOBALS['_MAX']['CONF']['testPlugin']['setting1']));
        $this->assertFalse(isset($GLOBALS['_MAX']['CONF']['testPlugin']['setting2']));
        $this->assertFalse(isset($GLOBALS['_MAX']['CONF']['testPlugin']['setting3']));

        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'tables_testplugin';
        $doAppVar->find(true);
        $this->assertNull($doAppVar->value, 'Expected null got ' . $doAppVar->value);
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'testPlugin_version';
        $doAppVar->find(true);
        $this->assertNull($doAppVar->value, 'Expected null got ' . $doAppVar->value);

        $doPrefs = OA_Dal::factoryDO('preferences');
        $doPrefs->preference_name = 'testPlugin_preference1';
        $doPrefs->find(true);
        $this->assertNull($doPrefs->account_type, 'Expected null got ' . $doPrefs->account_type);
        $doPrefs = OA_Dal::factoryDO('preferences');
        $doPrefs->preference_name = 'testPlugin_preference2';
        $doPrefs->find(true);
        $this->assertNull($doPrefs->account_type, 'Expected null got ' . $doPrefs->account_type);

        $aTables = OA_DB_Table::listOATablesCaseSensitive('testplugin_table');
        $this->assertEquals(0, count($aTables));

        TestEnv::restoreConfig();
    }

    public function testUpgradePackageRemovesFiles(): void
    {
        $setting = '#\s*<setting key=.*?</setting>#s';
        $image = '#\s*<file path="{ADMINPATH}/images/">.*?</file>#';

        // The installed version has no settings, the new one no longer has the images
        $old = $this->createPackage('old', fn (string $xml): string => preg_replace($setting, '', $xml));
        $new = $this->createPackage(
            'new',
            fn (string $xml): string => str_replace('<version>0.0.1<', '<version>0.0.2<', preg_replace($image, '', $xml)),
            ['www/admin/plugins/testPlugin/images/testPlugin1.jpg', 'www/admin/plugins/testPlugin/images/testPlugin2.jpg'],
        );

        $path = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'] . 'testPlugin/';

        try {
            $oPkgMgr = new OX_PluginManager();
            $this->assertTrue($oPkgMgr->installPackage(['tmp_name' => $old, 'name' => 'testPluginPackage.zip']), implode("\n", $oPkgMgr->aErrors));
            $this->assertFileExists($path . 'images/testPlugin1.jpg');
            $this->assertFileExists($path . 'images/testPlugin2.jpg');

            $oPkgMgr = new OX_PluginManager();
            $this->assertTrue($oPkgMgr->upgradePackage(['tmp_name' => $new, 'name' => 'testPluginPackage.zip'], 'testPluginPackage'), implode("\n", $oPkgMgr->aErrors));
            $this->assertSame([], $oPkgMgr->aErrors);

            $this->assertDirectoryDoesNotExist($path . 'images');
            $this->assertFileExists($path . 'testPlugin-index.php');
            $this->assertFileExists($path . 'templates/testPlugin.html');
            $this->assertSame('setval1', $GLOBALS['_MAX']['CONF']['testPlugin']['setting1'] ?? null);
        } finally {
            (new OX_PluginManager())->uninstallPackage('testPluginPackage');
            unlink($old);
            unlink($new);
            TestEnv::restoreConfig();
        }
    }

    /**
     * Creates a changed copy of the test package
     *
     * @param callable(string): string $change Changes the definitions
     * @param list<string> $aDeleted The files to leave out
     */
    private function createPackage(string $name, callable $change, array $aDeleted = []): string
    {
        $file = MAX_PATH . "/var/testPluginPackage-{$name}.zip";
        copy(MAX_PATH . $this->testpathData . 'zipInstallTest/testPluginPackage.zip', $file);

        $oZip = new ZipArchive();
        $this->assertTrue($oZip->open($file));
        foreach (['plugins/etc/testPluginPackage.xml', 'plugins/etc/testPlugin/testPlugin.xml'] as $definition) {
            $oZip->addFromString($definition, $change($oZip->getFromName($definition)));
        }
        foreach ($aDeleted as $deleted) {
            $this->assertTrue($oZip->deleteName($deleted));
        }
        $oZip->close();

        return $file;
    }

    public function test_getPackageDiagnostics(): void
    {
        $oPkgMgr = new OX_PluginManager();
        $file = MAX_PATH . $this->testpathData . 'zipDiagnosticTest/testPluginPackage.zip';

        unset($GLOBALS['_MAX']['CONF']['plugins']['testPluginPackage']);
        unset($GLOBALS['_MAX']['CONF']['pluginGroupComponents']['testPlugin001']);

        //install
        $this->assertTrue((bool) $oPkgMgr->installPackage(['tmp_name' => $file, 'name' => 'testPluginPackage.zip']));
        if (!empty($oPkgMgr->aErrors)) {
            foreach ($oPkgMgr->aErrors as $error) {
                $this->fail($error);
            }
        }

        $aResultGood = $oPkgMgr->getPackageDiagnostics('testPluginPackage');

        $this->assertFalse((bool) $aResultGood['plugin']['error']);

        unlink(MAX_PATH . $oPkgMgr->pathPluginsAdmin . 'testPlugin001/' . 'testPlugin-common.php');

        $oPkgMgr->_unregisterSettings('testPlugin001', false);

        unset($GLOBALS['_MAX']['CONF']['testPlugin001']);
        unset($GLOBALS['_MAX']['CONF']['testPlugin001']['setting1']);

        $oPkgMgr->_unregisterPluginVersion('testPlugin001');
        $oPkgMgr->_unregisterSchemaVersion('testPlugin001');

        $oPkgMgr->_unregisterPreferences('testPlugin001', $aResultGood['groups'][1]['install']['conf']['preferences']);

        $oPkgMgr->_dropTables('testPlugin', $aResultGood['groups'][1]['install']['schema']);

        $aResultBad = $oPkgMgr->getPackageDiagnostics('testPluginPackage');

        $this->assertTrue((bool) $aResultBad['groups'][1]['error']);

        //uninstall
        $this->assertTrue((bool) $oPkgMgr->uninstallPackage('testPluginPackage'));
        TestEnv::restoreConfig();
    }
}
