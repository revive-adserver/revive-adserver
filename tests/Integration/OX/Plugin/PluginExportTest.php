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

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use Language_Loader;
use TestEnv;
use OX_PluginExport;
use OA_DB_Table;
use PclZip;

require_once LIB_PATH . '/Plugin/PluginExport.php';
/**
 * A class for testing the Test_OX_PluginManager class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class PluginExportTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public $testpathData = '/lib/OX/Plugin/tests/data/';
    public $testpathPackages = '/lib/OX/Plugin/tests/data/plugins/etc/';
    public $testpathPluginsAdmin = '/lib/OX/Plugin/tests/data/www/admin/plugins/';
    public $testpathPlugins = '/lib/OX/Plugin/tests/data/plugins/';
    public $testpathDataObjects = '/var/';


    protected function tearDown(): void
    {
        TestEnv::clearMenuCache();
    }

    public function test_backupTables()
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['repo'] = $GLOBALS['_MAX']['CONF']['pluginPaths']['repo'] . '|' . MAX_PATH . $this->testpathData . 'plugins_repo/';
        $zipFile = $this->testpathData . 'plugins_repo/' . 'testPluginPackage_v3.zip';
        $plugin = $this->testpathData . 'plugins_repo/' . 'testPluginPackage.zip';
        if (file_exists($zipFile) && (!unlink($zipFile))) {
            $this->fail('error unlinking ' . $zipFile);
            return false;
        }
        if (!copy(MAX_PATH . $zipFile, MAX_PATH . $plugin)) {
            $this->fail('error copying ' . $zipFile);
            return false;
        }
        if (!file_exists(MAX_PATH . $plugin)) {
            $this->fail('file does not exist ' . $plugin);
            return false;
        }
        TestEnv::installPluginPackage('testPluginPackage', false);
        $prefix = $GLOBALS['_MAX']['CONF']['table']['prefix'];

        $oExport = new OX_PluginExport();
        $oExport->init('testPluginPackage');

        $aTables = OA_DB_Table::listOATablesCaseSensitive('testplugin_table');
        $this->assertEquals(1, count($aTables));
        $this->assertEquals($aTables[0], $prefix . 'testplugin_table');

        $this->assertTrue((bool) $oExport->backupTables('testPluginPackage'));

        $aTables = OA_DB_Table::listOATablesCaseSensitive('testplugin_table');
        $this->assertEquals(2, count($aTables));
        $this->assertEquals($aTables[0], $prefix . 'testplugin_table');
        $this->assertMatchesRegularExpression('/' . $prefix . 'testplugin_table_' . date('Ymd') . '_[\d]{6}/', $aTables[1]);

        TestEnv::uninstallPluginPackage('testPluginPackage', false);
        TestEnv::restoreConfig();
        TestEnv::restoreEnv();
    }

    public function test_makeDirectory(): void
    {
        $oExport = new OX_PluginExport();
        $dir = MAX_PATH . '/var/tmp/export';
        @rmdir($dir);
        $this->assertFalse(file_exists($dir));
        $this->assertTrue((bool) $oExport->_makeDirectory($dir));
        $this->assertTrue(file_exists($dir));
        @rmdir($dir);

        $dir = MAX_PATH . '/var/tmp/export/test';
        @rmdir($dir);
        $this->assertFalse(file_exists($dir));
        $this->assertTrue((bool) $oExport->_makeDirectory($dir));
        $this->assertTrue(file_exists($dir));
        @rmdir($dir);
    }

    public function test_compileContents_admin_with_schema(): void
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'] = $this->testpathPackages;
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = $this->testpathPlugins;
        $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'] = $this->testpathPluginsAdmin;

        $pathPackages = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $pathPlugins = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'];
        $pathAdmin = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'];

        $oExport = new OX_PluginExport();
        $oExport->_compileContents('testPluginPackage');
        $this->assertIsArray($oExport->aFileList);
        $this->assertEquals(18, count($oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPluginPackage.xml', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPluginPackage.readme.txt', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/testPlugin.xml', $oExport->aFileList));
        // spare file - this should not be included
        $this->assertFalse(in_array($pathPackages . 'testPlugin/etc/testScript.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/etc/postscript_testPlugin.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/processPreferences.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/etc/tables_testplugin.xml', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/etc/changes/schema_tables_testPlugin_001.xml', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/etc/DataObjects/db_schema.ini', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/etc/DataObjects/db_schema.links.ini', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'testPlugin/etc/DataObjects/Testplugin_table.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathAdmin . 'testPlugin/testPlugin-index.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathAdmin . 'testPlugin/testPlugin-common.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathAdmin . 'testPlugin/testPlugin-page.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathAdmin . 'testPlugin/images/testPlugin1.jpg', $oExport->aFileList));
        $this->assertTrue(in_array($pathAdmin . 'testPlugin/images/testPlugin2.jpg', $oExport->aFileList));
        $this->assertTrue(in_array($pathAdmin . 'testPlugin/templates/testPlugin.html', $oExport->aFileList));

        TestEnv::restoreConfig();
    }

    /*function test_compileDirectories_admin_with_schema()
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['packages']     = $this->testpathPackages;
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins']   = $this->testpathPlugins;
        $GLOBALS['_MAX']['CONF']['pluginPaths']['admin']        = $this->testpathPluginsAdmin;

        $pathPackages     = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $pathPlugins      = $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'];
        $pathAdmin        = $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'];

        $oExport    = new OX_PluginExport();
        $oExport->_compileContents('testPluginPackage');
        $oExport->_compileDirectories('testPluginPackage');

        $this->assertIsA($oExport->aDirList,'array');
        $this->assertEqual(count($oExport->aDirList),10);
        $this->assertTrue(in_array(rtrim($pathPackages,'/'), $oExport->aDirList));
        $this->assertTrue(in_array(rtrim($pathPlugins,'/'), $oExport->aDirList));
        $this->assertTrue(in_array($pathPackages.'testDepends', $oExport->aDirList));
        $this->assertTrue(in_array($pathPackages.'testPlugin', $oExport->aDirList));
        $this->assertTrue(in_array($pathPackages.'testPlugin/etc', $oExport->aDirList));
        $this->assertTrue(in_array($pathPackages.'testPlugin/etc/changes', $oExport->aDirList));
        $this->assertTrue(in_array($pathPackages.'testPlugin/etc/DataObjects', $oExport->aDirList));
        $this->assertTrue(in_array($pathAdmin.'testPlugin', $oExport->aDirList));
        $this->assertTrue(in_array($pathAdmin.'testPlugin/templates', $oExport->aDirList));
        $this->assertTrue(in_array($pathAdmin.'testPlugin/images', $oExport->aDirList));

        TestEnv::restoreConfig();
    }*/

    public function test_compileContents_extension_no_schema(): void
    {
        TestEnv::installPluginPackage('openXTests', false);

        $pathPackages = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $pathPlugins = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'];
        $pathAdmin = MAX_PATH . $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'];

        $oExport = new OX_PluginExport();
        $oExport->_compileContents('openXTests');
        $this->assertIsArray($oExport->aFileList);
        $this->assertEquals(4, count($oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'openXTests.xml', $oExport->aFileList));
        $this->assertTrue(in_array($pathPackages . 'Dummy/Dummy.xml', $oExport->aFileList));
        $this->assertTrue(in_array($pathPlugins . 'deliveryLimitations/Dummy/Dummy.class.php', $oExport->aFileList));
        $this->assertTrue(in_array($pathPlugins . 'deliveryLimitations/Dummy/Dummy.delivery.php', $oExport->aFileList));

        TestEnv::uninstallPluginPackage('openXTests', false);
        TestEnv::restoreConfig();
    }

    /*function test_compileDirectories_extension_no_schema()
    {
        TestEnv::installPluginPackage('openXTests', false);

        $pathPackages     = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $pathPlugins      = $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'];
        $pathAdmin        = $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'];

        $oExport    = new OX_PluginExport();
        $oExport->_compileContents('openXTests');
        $oExport->_compileDirectories('openXTests');
        $this->assertIsA($oExport->aDirList,'array');
        $this->assertEqual(count($oExport->aDirList),4);
        $baseDir = MAX_PATH.'/var/tmp/openXTests';
        $this->assertTrue(in_array(rtrim($pathPlugins,'/'), $oExport->aDirList));
        $this->assertTrue(in_array(rtrim($pathPackages,'/'), $oExport->aDirList));
        $this->assertTrue(in_array($pathPackages.'Dummy', $oExport->aDirList));
        $this->assertTrue(in_array($pathPlugins.'deliveryLimitations/Dummy', $oExport->aDirList));

        TestEnv::uninstallPluginPackage('openXTests', false);
        TestEnv::restoreConfig();
    }*/


    public function test_compressFiles(): void
    {
        $dirOut = MAX_PATH . '/var/';
        @unlink($dirOut . 'test.zip');
        $oExport = new OX_PluginExport();
        $oExport->outputDir = $dirOut;
        $oExport->_addToFileList($this->testpathData . 'bar.xml');
        $oExport->_addToFileList($this->testpathPackages . 'testPluginPackage.xml');
        $this->assertTrue((bool) $oExport->_compressFiles('test'));
        $this->assertTrue(file_exists($dirOut . 'test.zip'));

        $oZip = new PclZip($dirOut . 'test.zip');
        $aContents = $oZip->listContent();
        $this->assertIsArray($aContents);
        $this->assertEquals(2, count($aContents));
        $this->assertEquals($aContents[0]['filename'], ltrim($this->testpathData, '/') . 'bar.xml');
        $this->assertEquals('ok', $aContents[0]['status']);
        $this->assertEquals($aContents[0]['stored_filename'], ltrim($this->testpathData, '/') . 'bar.xml');
        $this->assertEquals('ok', $aContents[1]['status']);
        $this->assertEquals($aContents[1]['filename'], ltrim($this->testpathPackages, '/') . 'testPluginPackage.xml');
        $this->assertEquals($aContents[1]['stored_filename'], ltrim($this->testpathPackages, '/') . 'testPluginPackage.xml');

        @unlink($dirOut . 'test.zip');
    }

    public function test_exportPlugin(): void
    {
        TestEnv::installPluginPackage('openXTests', false);

        $pathPackages = $GLOBALS['_MAX']['CONF']['pluginPaths']['packages'];
        $pathPlugins = $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'];
        $pathAdmin = $GLOBALS['_MAX']['CONF']['pluginPaths']['admin'];

        $oExport = new OX_PluginExport();
        $oExport->init('openXTests');
        $pathExport = $oExport->outputDir;
        @unlink($pathExport . 'openXTests.zip');

        $this->assertTrue((bool) $oExport->exportPlugin('openXTests'));

        $baseDir = MAX_PATH . '/var/tmp/openXTests';

        $this->assertTrue(file_exists($pathExport . 'openXTests.zip'));

        $oZip = new PclZip($pathExport . 'openXTests.zip');
        $aContents = $oZip->listContent();
        $this->assertIsArray($aContents);
        $this->assertEquals(4, count($aContents));

        $this->assertEquals('ok', $aContents[0]['status']);
        $this->assertEquals($aContents[0]['filename'], ltrim($pathPackages, '/') . 'Dummy/Dummy.xml');
        $this->assertEquals($aContents[0]['stored_filename'], ltrim($pathPackages, '/') . 'Dummy/Dummy.xml');

        $this->assertEquals('ok', $aContents[1]['status']);
        $this->assertEquals($aContents[1]['filename'], ltrim($pathPlugins, '/') . 'deliveryLimitations/Dummy/Dummy.class.php');
        $this->assertEquals($aContents[1]['stored_filename'], ltrim($pathPlugins, '/') . 'deliveryLimitations/Dummy/Dummy.class.php');

        $this->assertEquals('ok', $aContents[2]['status']);
        $this->assertEquals($aContents[2]['filename'], ltrim($pathPlugins, '/') . 'deliveryLimitations/Dummy/Dummy.delivery.php');
        $this->assertEquals($aContents[2]['stored_filename'], ltrim($pathPlugins, '/') . 'deliveryLimitations/Dummy/Dummy.delivery.php');

        $this->assertEquals('ok', $aContents[3]['status']);
        $this->assertEquals($aContents[3]['filename'], ltrim($pathPackages, '/') . 'openXTests.xml');
        $this->assertEquals($aContents[3]['stored_filename'], ltrim($pathPackages, '/') . 'openXTests.xml');

        @unlink($pathExport . 'openXTests.zip');

        $aContentsNew = $aContents;

        $oZip = new PclZip(MAX_PATH . '/plugins_repo/release/openXTests.zip');
        $aContentsOld = $oZip->listContent();
        foreach ($aContentsOld as $i => $aItemOld) {
            if (!$aItemOld['folder']) {
                foreach ($aContentsNew as $n => $aItemNew) {
                    if (($aItemOld['filename'] == $aItemNew['filename']) &&
                         ($aItemOld['stored_filename'] == $aItemNew['stored_filename']) &&
                         ($aItemOld['size'] == $aItemNew['size']) &&
                         ($aItemOld['crc'] == $aItemNew['crc'])
                    ) {
                        unset($aContentsOld[$i]);
                        unset($aContentsNew[$n]);
                        break;
                    }
                }
            } else {
                // For somewhat reason "new" doesn't seem to contain folders. Bug?
                unset($aContentsOld[$i]);
            }
        }
        $this->assertFalse((bool) count($aContentsNew));
        $this->assertFalse((bool) count($aContentsOld));

        TestEnv::uninstallPluginPackage('openXTests', false);
        TestEnv::restoreConfig();
    }

    /*    function test_copyFiles()
        {
            $oExport = new OX_PluginExport();
            $oExport->baseDir = MAX_PATH.'/var/tmp';

            $dirData = MAX_PATH.'/var/tmp'.$this->testpathData;
            @rmdir($dirData);
            $this->assertFalse(file_exists($dirData));
            $this->assertTrue($oExport->_makeDirectory($oExport->baseDir.$this->testpathData));
            $this->assertTrue(file_exists($dirData));

            $dirPkgs = MAX_PATH.'/var/tmp'.$this->testpathPackages;
            @rmdir($dirPkgs);
            $this->assertFalse(file_exists($dirPkgs));
            $this->assertTrue($oExport->_makeDirectory($oExport->baseDir.$this->testpathPackages));
            $this->assertTrue(file_exists($dirPkgs));

            $oExport->aFileList[] = $this->testpathData.'bar.xml';
            $oExport->aFileList[] = $this->testpathPackages.'testPluginPackage.xml';
            $oExport->_copyFiles();

            $this->assertTrue(file_exists($dirData.'bar.xml'));
            $this->assertTrue(file_exists($dirPkgs.'testPluginPackage.xml'));

            @unlink($dirData.'bar.xml');
            @unlink($dirPkgs.'testPluginPackage.xml');
            @rmdir($dirData);
            @rmdir($dirPkgs);
        }

        function test_makeDirectories()
        {
            $baseDir = MAX_PATH.'/var/tmp/test';
            @rmdir($baseDir.'/test1/test2/test3');
            @rmdir($baseDir.'/test1/test2');
            @rmdir($baseDir.'/test1');
            @rmdir($baseDir.'/test2');
            $this->assertFalse(file_exists($baseDir.'/test1'));
            $this->assertFalse(file_exists($baseDir.'/test1/test2'));
            $this->assertFalse(file_exists($baseDir.'/test1/test2/test3'));
            $this->assertFalse(file_exists($baseDir.'/test2'));

            $oExport    = new OX_PluginExport();
            $oExport->baseDir = $baseDir;
            $oExport->aDirList[] = '/test1';
            $oExport->aDirList[] = '/test1/test2/test3';
            $oExport->aDirList[] = '/test2';
            $oExport->_makeDirectories();
            $this->assertTrue(file_exists($baseDir.'/test1'));
            $this->assertTrue(file_exists($baseDir.'/test1/test2/test3'));
            $this->assertTrue(file_exists($baseDir.'/test2'));
            @rmdir($baseDir.'/test1/test2/test3');
            @rmdir($baseDir.'/test1/test2');
            @rmdir($baseDir.'/test1');
            @rmdir($baseDir.'/test2');
        }
    */
}
