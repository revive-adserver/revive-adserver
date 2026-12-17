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

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/SessionStorage.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallStatus.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallUtils.php';

use RV\Upgrade\InstallJobs;
use RV\Upgrade\PluginInstaller;

/**
 * A class for testing RV\Upgrade\InstallJobs
 *
 * @package    Revive
 * @subpackage TestSuite
 */
class Test_RV_Upgrade_InstallJobs extends UnitTestCase
{
    public function testPluginsOnUpgrade()
    {
        // Mock install status to mark update process
        Mock::generatePartial(
            'OX_Admin_UI_Install_InstallStatus',
            'OX_Admin_UI_Install_InstallStatusMock',
            ['isUpgrade'],
        );
        $oInstallStatus = new OX_Admin_UI_Install_InstallStatusMock($this);
        $oInstallStatus->setReturnValue('isUpgrade', true);

        $oStorage = OX_Admin_UI_Install_InstallUtils::getSessionStorage();
        $oStorage->set('installStatus', $oInstallStatus);

        $aDefaultPlugins = [];
        include MAX_PATH . '/etc/default_plugins.php';

        // set default plugins as installed except last one
        $GLOBALS['_MAX']['CONF']['plugins'] = [];
        foreach ($aDefaultPlugins as $aPlugin) {
            $GLOBALS['_MAX']['CONF']['plugins'][$aPlugin['name']] = true;
            $lastPlugin = $aPlugin['name'];
        }
        unset($GLOBALS['_MAX']['CONF']['plugins'][$lastPlugin]);

        $GLOBALS['strPluginTaskChecking'] = 'Checking';
        $GLOBALS['strPluginTaskInstalling'] = 'Installing';
        $aExpected = [];
        foreach (array_keys($GLOBALS['_MAX']['CONF']['plugins']) as $pluginName) {
            $aExpected[] = [
                'id' => 'plugin:' . $pluginName,
                'type' => 'plugin',
                'name' => $pluginName,
                'label' => 'Checking: ' . InstallJobs::displayName($pluginName),
                'action' => PluginInstaller::ACTION_CHECK,
            ];
        }
        $aExpected[] = [
            'id' => 'plugin:' . $lastPlugin,
            'type' => 'plugin',
            'name' => $lastPlugin,
            'label' => 'Installing: ' . InstallJobs::displayName($lastPlugin),
            'action' => PluginInstaller::ACTION_INSTALL,
        ];

        // Plugins shipped as packages are all bundled ones
        $this->assertEqual(InstallJobs::plugins(), $aExpected);
        $oStorage->set('installStatus', null);
    }

    public function testPostUpgradeTasks()
    {
        Mock::generatePartial(
            'OA_Upgrade',
            'OA_UpgradeMock',
            ['getPostUpgradeTasks'],
        );

        $oUpgrade = new OA_UpgradeMock($this);
        $oUpgrade->setReturnValue('getPostUpgradeTasks', ['task_1', 'task_2']);
        $GLOBALS['strPostInstallTaskRunning'] = 'Running task';

        $this->assertEqual(InstallJobs::postUpgradeTasks($oUpgrade), [
            ['id' => 'task:task_1', 'type' => 'task', 'name' => 'task_1', 'label' => 'Running task: task_1'],
            ['id' => 'task:task_2', 'type' => 'task', 'name' => 'task_2', 'label' => 'Running task: task_2'],
        ]);
    }

    public function testDisplayName()
    {
        $this->assertEqual(InstallJobs::displayName('openXBannerTypes'), 'Banner Types Plugin');
        $this->assertEqual(InstallJobs::displayName('apVideo'), 'apVideo');
    }
}
