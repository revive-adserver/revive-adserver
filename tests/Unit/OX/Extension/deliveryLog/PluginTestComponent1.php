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
 * Class used in tests - component1
 *
 */
class PluginTestComponent1 extends PluginTestComponentCommon
{
    public function getDependencies()
    {
        return [
            'extension1:group1:component1' => [
                'extension1:group1:component2', // component1 depends on component2
            ],
        ];
    }

    public function getComponentIdentifier()
    {
        return 'extension1:group1:component1';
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
