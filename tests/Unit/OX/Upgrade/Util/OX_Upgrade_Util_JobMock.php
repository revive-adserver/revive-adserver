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

namespace RV\Tests\Unit\OX\Upgrade\Util;

use OX_Upgrade_Util_Job;

require_once MAX_PATH . '/lib/OX/Upgrade/Util/Job.php';
class OX_Upgrade_Util_JobMock extends OX_Upgrade_Util_Job
{
    public static function setLogger($oLogger)
    {
        self::$oLogger = $oLogger;
    }
}
