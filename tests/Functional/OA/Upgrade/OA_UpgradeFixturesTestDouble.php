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

namespace RV\Tests\Functional\OA\Upgrade;

use OA_Upgrade;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';

/**
 * The test packages in lib/OA/Upgrade/tests/data/changes are numbered 2.3.x
 */
class OA_UpgradeFixturesTestDouble extends OA_Upgrade
{
    public const MIN_UPGRADE_VERSION = '0';
}
