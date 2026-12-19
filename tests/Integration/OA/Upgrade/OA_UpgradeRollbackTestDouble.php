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
// change visibility of _rollbackPutAdmin method
class OA_UpgradeRollbackTestDouble extends OA_Upgrade
{
    public function _rollbackPutAdmin()
    {
        parent::_rollbackPutAdmin();
    }
}
