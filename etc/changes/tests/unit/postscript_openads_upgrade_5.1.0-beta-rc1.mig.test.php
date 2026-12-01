<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| https://www.revive-adserver.com                                           |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/etc/changes/postscript_openads_upgrade_5.1.0-beta-rc1.php';

/**
 * Tests that upgrading from versions older than 5.1.0 rebuilds the banner cache.
 *
 * @package    changes
 * @subpackage TestSuite
 */
class Migration_postscript_5_1_0_beta_rc1Test extends UnitTestCase
{
    public function testPackageRunsPostscript()
    {
        $oXml = simplexml_load_file(MAX_PATH . '/etc/changes/openads_upgrade_5.1.0-beta-rc1.xml');

        $this->assertEqual('postscript_openads_upgrade_5.1.0-beta-rc1.php', (string) $oXml->postscript);
    }

    public function testExecute()
    {
        Mock::generatePartial(
            'OA_Upgrade',
            $mockUpgrade = 'OA_Upgrade' . rand(),
            ['addPostUpgradeTask'],
        );
        $oUpgrade = new $mockUpgrade($this);
        $oUpgrade->expectOnce('addPostUpgradeTask', ['Rebuild_Banner_Cache']);

        $postscript = new RV_UpgradePostscript_5_1_0_beta_rc1();
        $this->assertTrue($postscript->execute([$oUpgrade]));
    }
}
