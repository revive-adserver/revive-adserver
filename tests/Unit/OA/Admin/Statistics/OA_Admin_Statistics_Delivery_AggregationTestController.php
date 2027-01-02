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

namespace RV\Tests\Unit\OA\Admin\Statistics;

use OA_Admin_Statistics_Delivery_CommonEntity;
use OA_StatisticsFieldsDelivery_Default;

require_once MAX_PATH . '/lib/OA/Admin/Statistics/Delivery/CommonEntity.php';
class OA_Admin_Statistics_Delivery_AggregationTestController extends OA_Admin_Statistics_Delivery_CommonEntity
{
    public function __construct()
    {
        // Initialize the real statistics fields without constructing the page UI.
        $plugin = new OA_StatisticsFieldsDelivery_Default();
        $this->aPlugins = [$plugin];
        $this->aEmptyRow = $plugin->getEmptyRow();
        $this->aColumns = array_fill_keys(array_keys($this->aEmptyRow), true);
        $this->aTotal = $this->aEmptyRow;
    }

    public function start()
    {
    }
}
