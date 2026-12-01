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

$className = 'RV_UpgradePostscript_5_1_0_beta_rc1';

class RV_UpgradePostscript_5_1_0_beta_rc1
{
    /** @var OA_Upgrade */
    public $oUpgrade;

    public function execute($aParams): bool
    {
        $this->oUpgrade = $aParams[0];

        // Banner caches built before 5.1.0 pass an unencoded click URL to the clickTag parameter
        $this->oUpgrade->addPostUpgradeTask('Rebuild_Banner_Cache');

        return true;
    }
}
