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
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallStatus.php';

Mock::generatePartial(
    'OA_Upgrade',
    'PartialMock_OA_Upgrade_InstallStatus',
    ['isRecoveryRequired', 'isFreshInstall', 'canUpgradeOrInstall'],
);

class Test_OX_Admin_UI_Install_InstallStatus extends UnitTestCase
{
    private function getUpgrader(bool $isFreshInstall, int $status = OA_STATUS_NOT_INSTALLED)
    {
        $oUpgrader = new PartialMock_OA_Upgrade_InstallStatus($this);
        $oUpgrader->setReturnValue('isRecoveryRequired', false);
        $oUpgrader->setReturnValue('isFreshInstall', $isFreshInstall);
        $oUpgrader->existing_installation_status = $status;

        return $oUpgrader;
    }

    public function tearDown()
    {
        TestEnv::restoreConfig();
    }

    public function testNewInstallationIsOutdatedWhenAnExistingOneIsConfigured()
    {
        $oStatus = new OX_Admin_UI_Install_InstallStatus($this->getUpgrader(true));
        $this->assertTrue($oStatus->isInstall());

        unset($GLOBALS['_MAX']['CONF']['max']['installed']);
        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '';
        $this->assertFalse($oStatus->isOutdated());

        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '1';
        $this->assertTrue($oStatus->isOutdated());

        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '';
        $GLOBALS['_MAX']['CONF']['max']['installed'] = '1';
        $this->assertTrue($oStatus->isOutdated());
    }

    public function testUpgradeIsNotOutdated()
    {
        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '1';
        $oStatus = new OX_Admin_UI_Install_InstallStatus($this->getUpgrader(false, OA_STATUS_CAN_UPGRADE));

        $this->assertTrue($oStatus->isUpgrade());
        $this->assertFalse($oStatus->isOutdated());
    }
}
