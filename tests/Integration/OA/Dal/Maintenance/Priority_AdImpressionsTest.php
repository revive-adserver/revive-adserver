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

namespace RV\Tests\Integration\OA\Dal\Maintenance;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Dal_Maintenance_Priority;
use OA_DB_Table_Priority;
use OA_DB;
use TestEnv;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
/**
 * A class for testing the non-DB specific OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_AdImpressionsTest extends TestCase
{
    /**
     * A method to test the setRequiredAdImpressions method.
     */
    public function testSaveRequiredAdImpressions(): void
    {
        $oDal = new OA_Dal_Maintenance_Priority();
        $oTable = OA_DB_Table_Priority::singleton();
        $oTable->createTable('tmp_ad_required_impression');
        $GLOBALS['_OA']['DB_TABLES']['tmp_ad_required_impression'] = true;
        $aData = [
            [
                'ad_id' => 23,
                'required_impressions' => 140,
            ],
        ];
        $result = $oDal->saveRequiredAdImpressions($aData);
        $oDbh = OA_DB::singleton();
        $query = "SELECT * FROM " . $oDbh->quoteIdentifier('tmp_ad_required_impression', true);
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchAll();
        $this->assertTrue(is_array($aRow));
        $this->assertTrue(count($aRow) == 1);
        $aItem = $aRow[0];
        $this->assertTrue(array_key_exists('ad_id', $aItem));
        $this->assertTrue(array_key_exists('required_impressions', $aItem));
        $this->assertEquals(23, $aItem['ad_id']);
        $this->assertEquals(140, $aItem['required_impressions']);
        unset($GLOBALS['_OA']['DB_TABLES']['tmp_ad_required_impression']);
        TestEnv::dropTempTables();
    }

    /**
     * A method to test the getRequiredAdImpressions method.
     */
    public function testGetRequiredAdImpressions(): void
    {
        $oDal = new OA_Dal_Maintenance_Priority();
        $oTable = OA_DB_Table_Priority::singleton();
        $oTable->createTable('tmp_ad_required_impression');
        $GLOBALS['_OA']['DB_TABLES']['tmp_ad_required_impression'] = true;
        $aData = [
            [
                'ad_id' => 23,
                'required_impressions' => 140,
            ],
            [
                'ad_id' => 29,
                'required_impressions' => 120,
            ],
        ];
        $result = $oDal->saveRequiredAdImpressions($aData);
        $aAdvertID = [
            1,
            2,
            29,
        ];
        $aData = $oDal->getRequiredAdImpressions($aAdvertID);
        $this->assertEquals(1, count($aData));
        $this->assertTrue(array_key_exists(29, $aData));
        $this->assertEquals(120, $aData[29]);
        unset($GLOBALS['_OA']['DB_TABLES']['tmp_ad_required_impression']);
        TestEnv::dropTempTables();
    }


    /**
     * A method to test the saveAllocatedImpressions method.
     */
    public function testSaveAllocatedImpressions(): void
    {
        $oDbh = OA_DB::singleton();
        $oDal = new OA_Dal_Maintenance_Priority();
        // Create the required temporary table for the tests
        $oTable = OA_DB_Table_Priority::singleton();
        $oTable->createTable('tmp_ad_zone_impression');
        // Prepare the test data
        $aData = [
            [
                'ad_id' => 56,
                'zone_id' => 11,
                'required_impressions' => 9997,
                'requested_impressions' => 9000,
            ],
            [
                'ad_id' => 56,
                'zone_id' => 12,
                'required_impressions' => 24,
                'requested_impressions' => 24,
            ],
        ];
        $result = $oDal->saveAllocatedImpressions($aData);
        $query = "SELECT * FROM " . $oDbh->quoteIdentifier('tmp_ad_zone_impression', true) . " ORDER BY ad_id, zone_id";
        $rc = $oDbh->query($query);
        $result = $rc->fetchAll();
        $this->assertTrue(is_array($result));
        $this->assertTrue(count($result) == 2);
        $tmp = $result[0];
        $this->assertTrue(array_key_exists('ad_id', $tmp));
        $this->assertEquals(56, $tmp['ad_id']);
        $this->assertTrue(array_key_exists('zone_id', $tmp));
        $this->assertEquals(11, $tmp['zone_id']);
        $this->assertTrue(array_key_exists('required_impressions', $tmp));
        $this->assertEquals(9997, $tmp['required_impressions']);
        $this->assertTrue(array_key_exists('requested_impressions', $tmp));
        $this->assertEquals(9000, $tmp['requested_impressions']);
        $tmp = $result[1];
        $this->assertTrue(array_key_exists('ad_id', $tmp));
        $this->assertEquals(56, $tmp['ad_id']);
        $this->assertTrue(array_key_exists('zone_id', $tmp));
        $this->assertEquals(12, $tmp['zone_id']);
        $this->assertTrue(array_key_exists('required_impressions', $tmp));
        $this->assertEquals(24, $tmp['required_impressions']);
        $this->assertTrue(array_key_exists('requested_impressions', $tmp));
        $this->assertEquals(24, $tmp['requested_impressions']);
        TestEnv::dropTempTables();
    }
}
