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

namespace RV\Tests\Integration\OA\Upgrade;

use OA_Upgrade;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
class OA_UpgradeCacheTestDouble extends OA_Upgrade
{
    public bool $allowUpgrade = true;

    public function disableAllPlugins($aPackages = '')
    {
        return true;
    }

    public function checkPermissionToCreateTable()
    {
        return $this->allowUpgrade;
    }

    public function detectOpenads($skipIntegrityCheck = false)
    {
        return false;
    }

    protected function upgradeCharset(): void
    {
    }

    protected function upgradeVersionStamp($timing)
    {
        return true;
    }
}
