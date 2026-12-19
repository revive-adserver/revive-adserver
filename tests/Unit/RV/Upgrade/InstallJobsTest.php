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

namespace RV\Tests\Unit\RV\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Upgrade;
use OX_Admin_UI_Install_InstallStatus;
use OX_Admin_UI_Install_InstallUtils;
use RV\Upgrade\InstallJobs;
use RV\Upgrade\PluginInstaller;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/SessionStorage.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallStatus.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallUtils.php';
/**
 * A class for testing RV\Upgrade\InstallJobs
 *
 * @package    Revive
 * @subpackage TestSuite
 */
#[Group('up')]
class InstallJobsTest extends TestCase
{
    public function testPluginsOnUpgrade(): void
    {
        // Mock install status to mark update process
        $oInstallStatus = $this->createPartialMock(OX_Admin_UI_Install_InstallStatus::class, ['isUpgrade']);
        $oInstallStatus->method('isUpgrade')->willReturn(true);

        $oStorage = OX_Admin_UI_Install_InstallUtils::getSessionStorage();
        $oStorage->set('installStatus', $oInstallStatus);

        $aDefaultPlugins = [];
        include MAX_PATH . '/etc/default_plugins.php';
        /** @var list<array{name: string}> $aDefaultPlugins Set by the included file */

        // set default plugins as installed except last one
        $aPlugins = [];
        foreach ($aDefaultPlugins as $aPlugin) {
            $aPlugins[$aPlugin['name']] = true;
        }
        $lastPlugin = array_key_last($aPlugins);
        unset($aPlugins[$lastPlugin]);
        $GLOBALS['_MAX']['CONF']['plugins'] = $aPlugins;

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
        $this->assertEquals($aExpected, InstallJobs::plugins());
        $oStorage->set('installStatus', null);
    }

    public function testPostUpgradeTasks(): void
    {
        $oUpgrade = $this->createPartialMock(OA_Upgrade::class, ['getPostUpgradeTasks']);
        $oUpgrade->method('getPostUpgradeTasks')->willReturn(['task_1', 'task_2']);
        $GLOBALS['strPostInstallTaskRunning'] = 'Running task';

        $this->assertEquals(
            [
                ['id' => 'task:task_1', 'type' => 'task', 'name' => 'task_1', 'label' => 'Running task: task_1'],
                ['id' => 'task:task_2', 'type' => 'task', 'name' => 'task_2', 'label' => 'Running task: task_2'],
            ],
            InstallJobs::postUpgradeTasks($oUpgrade),
        );
    }

    public function testDisplayName(): void
    {
        $this->assertEquals('Banner Types Plugin', InstallJobs::displayName('openXBannerTypes'));
        $this->assertEquals('apVideo', InstallJobs::displayName('apVideo'));
    }
}
