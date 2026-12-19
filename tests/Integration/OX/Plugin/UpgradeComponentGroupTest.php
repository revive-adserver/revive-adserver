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
use OX_PluginManager;
use OX_Plugin_UpgradeComponentGroup;
use OA_DB;
use OA_Dal;

require_once LIB_PATH . '/Plugin/UpgradeComponentGroup.php';
/**
 * A class for testing the Test_OX_Plugin_UpgradeComponentGroup class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class UpgradeComponentGroupTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    public $packageName = 'testPluginPackage';
    public $aUpload = ['name' => '', 'tmp_name' => ''];

    public $testpathData = '/lib/OX/Plugin/tests/data/plugins_repo/';


    protected function setUp(): void
    {
        $this->aUpload['name'] = $this->packageName . '.zip';
        $this->aUpload['tmp_name'] = MAX_PATH . $this->testpathData . $this->aUpload['name'];
    }

    public function testPackageUpgrade(): void
    {
        $this->checkCanUpgrade();
        $this->upgradeSchema();
        $this->upgradeConfig();
        $this->checkUpgradeDeletesFiles();
    }

    private function checkCanUpgrade(): void
    {
        $oPkgMgr = new OX_PluginManager();
        $oPkgMgr->uninstallPackage($this->packageName);

        // put the version 1 package in place
        $this->_switchFiles(1);

        // third param indicates whether pkg mgr is expecting an upgrade
        // this time it expects to install
        $this->assertTrue((bool) $oPkgMgr->_checkPackageContents($this->packageName . '.xml', $this->aUpload['tmp_name'], false));
        $this->assertEquals('0.0.1', $oPkgMgr->aParse['plugins'][1]['version']);

        // need to have version 1 installed
        $this->assertTrue((bool) $oPkgMgr->installPackage($this->aUpload));

        // Test 1 : package definition has same version than installation
        $aPlugin = $oPkgMgr->aParse['plugins'][1];
        $oUpgrader = new OX_Plugin_UpgradeComponentGroup($aPlugin, $oPkgMgr);
        $this->assertFalse((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_PLUGIN_CURRENT_VERSION, $oUpgrader->existing_installation_status);

        // Test 2 : package definition has lower version than installation
        $aPlugin['version'] = '0.0.0';
        $oUpgrader = new OX_Plugin_UpgradeComponentGroup($aPlugin, $oPkgMgr);
        $this->assertFalse((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_PLUGIN_VERSION_FAILED, $oUpgrader->existing_installation_status);

        // Test 3 : package definition has higher version than installation
        $aPlugin['version'] = '0.0.2';
        $oUpgrader = new OX_Plugin_UpgradeComponentGroup($aPlugin, $oPkgMgr);
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_PLUGIN_CAN_UPGRADE, $oUpgrader->existing_installation_status);

        // leave the version 1 package installed for next test (upgrade)
    }

    private function upgradeSchema(): void
    {
        $oPkgMgr = new OX_PluginManager();
        $zipFile = $this->aUpload['tmp_name'];

        // version 1 package should be installed

        // put the version 2 package in place
        $this->_switchFiles(2);

        $this->assertTrue((bool) $oPkgMgr->_checkPackageContents($this->packageName . '.xml', $zipFile, true));
        $aPlugin = $oPkgMgr->aParse['plugins'][1];
        $this->assertEquals('0.0.2', $aPlugin['version']);

        // Test 1 : upgrade to version 0.0.2 ; this involves 3 upgrade packages and 1 schema package
        $oUpgrader = new OX_Plugin_UpgradeComponentGroup($aPlugin, $oPkgMgr);
        $this->assertEquals('0.0.1', $oUpgrader->oVersioner->getApplicationVersion('testPlugin'));
        $this->assertEquals('001', $oUpgrader->oVersioner->getSchemaVersion('tables_testplugin'));
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_PLUGIN_CAN_UPGRADE, $oUpgrader->existing_installation_status);

        // decompress the zip file, 2nd param indicates overwrite previous files
        $oPkgMgr->_unpack($this->aUpload, true);
        // now that the files are in place, the upgrader can do a schema integrity check
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_PLUGIN_CAN_UPGRADE, $oUpgrader->existing_installation_status);
        $this->assertEquals(3, count($oUpgrader->aPackageList));

        $this->assertTrue((bool) $oUpgrader->upgrade());
        $this->assertEquals('0.0.2', $oUpgrader->oVersioner->getApplicationVersion('testPlugin'));
        $this->assertEquals('002', $oUpgrader->oVersioner->getSchemaVersion('tables_testplugin'));

        // leave the version 2 package installed for next test (upgrade menu, settings, prefs)
    }

    private function upgradeConfig(): void
    {
        $oPkgMgr = new OX_PluginManager();
        $zipFile = $this->aUpload['tmp_name'];

        // version 2 package should be installed

        // put the version 3 package in place
        $this->_switchFiles(3);

        $this->assertTrue((bool) $oPkgMgr->_checkPackageContents($this->packageName . '.xml', $zipFile, true));
        $aPlugin = $oPkgMgr->aParse['plugins'][1];
        $this->assertEquals('0.0.3', $aPlugin['version']);

        // Test 2 : upgrade to version 0.0.3 ; this involves 0 upgrade or schema packages, just a version stamp
        $oUpgrader = new OX_Plugin_UpgradeComponentGroup($aPlugin, $oPkgMgr);
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_CAN_UPGRADE, $oUpgrader->existing_installation_status);

        // decompress the zip file, 2nd param indicates overwrite previous files
        $oPkgMgr->_unpack($this->aUpload, true);
        // now that the files are in place, the upgrader can do a schema integrity check
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_CAN_UPGRADE, $oUpgrader->existing_installation_status);
        $this->assertEquals(0, count($oUpgrader->aPackageList));

        $aConf = &$GLOBALS['_MAX']['CONF'][$aPlugin['name']];

        // _upgradeConfig calls _upgradeSettings() and _upgradePreferences

        // Test 1 Settings

        // set non-default settings
        $aConf['setting1'] = 'testval1';
        $aConf['setting2'] = 'testval2';
        $aConf['setting3'] = 'testval3';
        $this->assertTrue((bool) $oUpgrader->_upgradeSettings());

        // old settings should have original values
        // new setting should have default value
        // deprecated setting should no longer exist
        $aConf = &$GLOBALS['_MAX']['CONF'][$aPlugin['name']];
        $this->assertEquals(3, count($aConf));
        $this->assertEquals('testval1', $aConf['setting1']);
        $this->assertEquals('testval2', $aConf['setting2']);
        $this->assertFalse(isset($aConf['setting3']));
        $this->assertEquals('setval4', $aConf['setting4']);

        // Test 2 Preferences

        $oDbh = OA_DB::singleton();
        $prefix = $aPlugin['name'] . '_';
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->find();
        while ($doPreferences->fetch()) {
            $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
            $doAccount_Preference_Assoc->whereAdd('preference_id = ' . $doPreferences->preference_id);
            $aPrefsOld[$doPreferences->preference_name] = [
                'permission' => $doPreferences->account_type,
                'id' => $doPreferences->preference_id,
                'acct_assoc' => $doAccount_Preference_Assoc->getAll(),
            ];
        }
        $this->assertEquals(2, count($aPrefsOld));
        $this->assertFalse(isset($aPrefsOld[$prefix . 'preference3']));
        $this->assertTrue(isset($aPrefsOld[$prefix . 'preference1']));
        $this->assertTrue(isset($aPrefsOld[$prefix . 'preference2']));
        $this->assertEquals('MANAGER', $aPrefsOld[$prefix . 'preference1']['permission']);
        $this->assertEquals('ADMIN', $aPrefsOld[$prefix . 'preference2']['permission']);

        $this->assertTrue(isset($aPrefsOld[$prefix . 'preference1']['acct_assoc']));
        $this->assertTrue(isset($aPrefsOld[$prefix . 'preference2']['acct_assoc']));
        $this->assertEquals('0', $aPrefsOld[$prefix . 'preference1']['acct_assoc'][0]['account_id']);
        $this->assertEquals('0', $aPrefsOld[$prefix . 'preference2']['acct_assoc'][0]['account_id']);

        $this->assertTrue((bool) $oUpgrader->_upgradePreferences());

        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->find();
        while ($doPreferences->fetch()) {
            $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
            $doAccount_Preference_Assoc->whereAdd('preference_id = ' . $doPreferences->preference_id);
            $aPrefsNew[$doPreferences->preference_name] = [
                'permission' => $doPreferences->account_type,
                'id' => $doPreferences->preference_id,
                'acct_assoc' => $doAccount_Preference_Assoc->getAll(),
            ];
        }
        $this->assertEquals(2, count($aPrefsNew));
        $this->assertFalse(isset($aPrefsNew[$prefix . 'preference2']));
        $this->assertTrue(isset($aPrefsNew[$prefix . 'preference1']));
        $this->assertTrue(isset($aPrefsNew[$prefix . 'preference3']));
        $this->assertEquals('MANAGER', $aPrefsNew[$prefix . 'preference1']['permission']);
        $this->assertEquals('ADMIN', $aPrefsNew[$prefix . 'preference3']['permission']);

        $this->assertTrue(isset($aPrefsNew[$prefix . 'preference1']['acct_assoc']));
        $this->assertTrue(isset($aPrefsNew[$prefix . 'preference3']['acct_assoc']));
        $this->assertEquals('0', $aPrefsNew[$prefix . 'preference1']['acct_assoc'][0]['account_id']);
        $this->assertEquals('0', $aPrefsNew[$prefix . 'preference3']['acct_assoc'][0]['account_id']);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->preference_id = $aPrefsOld['testPlugin_preference2']['id'];
        $this->assertFalse((bool) $doAccount_Preference_Assoc->find());

        // leave the version 3 package installed for next test
    }

    private function checkUpgradeDeletesFiles(): void
    {
        $oPkgMgr = new OX_PluginManager();
        $zipFile = $this->aUpload['tmp_name'];

        // version 3 package should be installed

        // put the version 4 package in place
        $this->_switchFiles(4);

        $this->assertTrue((bool) $oPkgMgr->_checkPackageContents($this->packageName . '.xml', $zipFile, true));
        $aPlugin = $oPkgMgr->aParse['plugins'][1];
        $this->assertEquals('0.0.4', $aPlugin['version']);

        // Test 2 : upgrade to version 0.0.4 ; this involves 0 upgrade or schema packages, just a version stamp
        $oUpgrader = new OX_Plugin_UpgradeComponentGroup($aPlugin, $oPkgMgr);
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_CAN_UPGRADE, $oUpgrader->existing_installation_status);

        // decompress the zip file, 2nd param indicates overwrite previous files
        $oPkgMgr->_unpack($this->aUpload, true);
        // now that the files are in place, the upgrader can do a schema integrity check
        $this->assertTrue((bool) $oUpgrader->canUpgrade());
        $this->assertEquals(OA_STATUS_CAN_UPGRADE, $oUpgrader->existing_installation_status);
        $this->assertEquals(0, count($oUpgrader->aPackageList));

        // check that new file is in place and old file is not
        $this->assertTrue(file_exists(MAX_PATH . '/www/admin/plugins/testPlugin/images/testPluginNew.jpg'));
        $this->assertFalse(file_exists(MAX_PATH . '/www/admin/plugins/testPlugin/images/testPlugin.jpg'));

        $oPkgMgr->uninstallPackage($this->packageName);
    }

    /**
     * copy a specific zipfile of $version
     * to the main package zipfile
     *
     * e.g.
     * copy testPluginPackage_v1.zip
     * to testPluginPackage.zip
     *
     * @param integer $version
     * @return boolean
     */
    public function _switchFiles($version)
    {
        $zipFile = $this->aUpload['tmp_name'];
        if (file_exists($zipFile) && (!unlink($zipFile))) {
            $this->fail('error unlinking ' . $zipFile);
            return false;
        }
        if (!copy(MAX_PATH . $this->testpathData . $this->packageName . '_v' . $version . '.zip', $zipFile)) {
            $this->fail('error copying ' . $zipFile);
            return false;
        }
        if (!file_exists($zipFile)) {
            $this->fail('file does not exist ' . $zipFile);
            return false;
        }
        return true;
    }
}
