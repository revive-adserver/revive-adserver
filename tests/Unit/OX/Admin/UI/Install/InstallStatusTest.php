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

namespace RV\Tests\Unit\OX\Admin\UI\Install;

use OA_Upgrade;
use OX_Admin_UI_Install_InstallStatus;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OX/Admin/UI/Install/InstallStatus.php';

#[Group('admin')]
class InstallStatusTest extends TestCase
{
    private array $aConf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->aConf = $GLOBALS['_MAX']['CONF'];
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF'] = $this->aConf;

        parent::tearDown();
    }

    private function getUpgrader(bool $isFreshInstall, int $status = OA_STATUS_NOT_INSTALLED): OA_Upgrade
    {
        $oUpgrader = $this->createPartialMock(OA_Upgrade::class, ['isRecoveryRequired', 'isFreshInstall', 'canUpgradeOrInstall']);
        $oUpgrader->method('isRecoveryRequired')->willReturn(false);
        $oUpgrader->method('isFreshInstall')->willReturn($isFreshInstall);
        $oUpgrader->existing_installation_status = $status;

        return $oUpgrader;
    }

    public function testNewInstallationIsOutdatedWhenAnExistingOneIsConfigured(): void
    {
        $oStatus = new OX_Admin_UI_Install_InstallStatus($this->getUpgrader(true));
        $this->assertTrue($oStatus->isInstall());

        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '';
        $this->assertFalse($oStatus->isOutdated());

        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '1';
        $this->assertTrue($oStatus->isOutdated());
    }

    public function testUpgradeIsNotOutdated(): void
    {
        $GLOBALS['_MAX']['CONF']['openads']['installed'] = '1';
        $oStatus = new OX_Admin_UI_Install_InstallStatus($this->getUpgrader(false, OA_STATUS_CAN_UPGRADE));

        $this->assertTrue($oStatus->isUpgrade());
        $this->assertFalse($oStatus->isOutdated());
    }
}
