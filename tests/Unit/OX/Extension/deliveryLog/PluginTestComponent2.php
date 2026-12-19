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
 * Class used in tests - component2
 *
 */
class PluginTestComponent2 extends PluginTestComponentCommon
{
    public function getDependencies()
    {
        return [
            'extension1:group1:component2' => [
                'extension1:group1:component3', // component2 depends on component3
            ],
        ];
    }

    public function getComponentIdentifier()
    {
        return 'extension1:group1:component2';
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
