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

namespace RV\Tests\Unit\Etc\Changes;

use OA_Upgrade;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RV_UpgradePostscript_5_1_0_beta_rc1;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/etc/changes/postscript_openads_upgrade_5.1.0-beta-rc1.php';

/**
 * Tests that upgrading from versions older than 5.1.0 rebuilds the banner cache
 */
#[Group('mig')]
class PostscriptOpenadsUpgrade510BetaRc1Test extends TestCase
{
    public function testPackageRunsPostscript(): void
    {
        $oXml = simplexml_load_file(MAX_PATH . '/etc/changes/openads_upgrade_5.1.0-beta-rc1.xml');

        $this->assertEquals('postscript_openads_upgrade_5.1.0-beta-rc1.php', (string) $oXml->postscript);
    }

    public function testExecute(): void
    {
        $oUpgrade = $this->createPartialMock(OA_Upgrade::class, ['addPostUpgradeTask']);
        $oUpgrade->expects($this->once())->method('addPostUpgradeTask')->with('Rebuild_Banner_Cache');

        $postscript = new RV_UpgradePostscript_5_1_0_beta_rc1();
        $this->assertTrue($postscript->execute([$oUpgrade]));
    }
}
