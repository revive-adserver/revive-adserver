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

require_once __DIR__ . '/PluginTestComponentCommon.php';
/**
 * Class used in tests - component3
 *
 */
class PluginTestComponent3 extends PluginTestComponentCommon
{
    public function getDependencies()
    {
        return [
            'extension1:group1:component3' => [ // component3 do not depend on anything
            ],
        ];
    }

    public function onInstall()
    {
        return false;
    }

    public function getComponentIdentifier()
    {
        return 'extension1:group1:component3';
    }

    public function getStatisticsName()
    {
        return 'fake_table';
    }

    public function getStatisticsMigration()
    {
        return false;
    }
}
