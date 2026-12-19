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

namespace RV\Tests\Unit\OX\Extension\deliveryLog;

use Plugins_DeliveryLog;

require_once MAX_PATH . '/lib/OX/Extension/deliveryLog/DeliveryLog.php';
/**
 * Class used in tests - component1
 *
 */
abstract class PluginTestComponentCommon extends Plugins_DeliveryLog
{
    public static $wasRecovered = false;

    public function onInstall()
    {
        return true;
    }

    public function onUninstall()
    {
        self::$wasRecovered = true;
    }

    public function checkRecovered()
    {
        return self::$wasRecovered;
    }

    public function getBucketName()
    {
        return 'foo';
    }

    public function getBucketTableColumns()
    {
        return [];
    }
}
