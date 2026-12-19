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
use OA_DB;
use OA_Dal_Maintenance_Priority;
use OA_Dal;
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
/**
 * A class for testing the getAdZoneAssociationsByAds() method of the non-DB
 * specific OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_getAdZoneAssociationsByAdsTest extends TestCase
{
    /**
     * A method to test the getAdZoneAssociationsByAds method.
     *
     * Test 1: Test with bad input, and ensure that an empty array is retuend.
     * Test 2: Test with no data, and ensure that an empty array is returned.
     * Test 3: Test with one ad/zone link, and ensure the correct data is returned.
     * Test 4: Test with a more complex set of data.
     */
    public function testGetAdZoneAssociationsByAds(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();
        $oDal = new OA_Dal_Maintenance_Priority();

        // Test 1
        $result = $oDal->getAdZoneAssociationsByAds(1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(0, count($result));

        // Test 2
        $aAdIds = [1];
        $result = $oDal->getAdZoneAssociationsByAds($aAdIds);
        $this->assertTrue(is_array($result));
        $this->assertEquals(0, count($result));

        // Test 3
        $doZones = OA_Dal::factoryDO('zones');
        $zoneId = DataGenerator::generateOne($doZones, true);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = 1;
        $doAdZone->zone_id = $zoneId;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $aAdIds = [1];
        $result = $oDal->getAdZoneAssociationsByAds($aAdIds);
        $this->assertTrue(is_array($result));
        $this->assertEquals(1, count($result));
        $this->assertTrue(is_array($result[1]));
        $this->assertEquals(1, count($result[1]));
        $this->assertTrue(is_array($result[1][0]));
        $this->assertEquals(1, count($result[1][0]));
        $this->assertTrue(isset($result[1][0]['zone_id']));
        $this->assertEquals(1, $result[1][0]['zone_id']);
        DataGenerator::cleanUp();

        // Test 4
        $zoneId1 = DataGenerator::generateOne($doZones, true);
        $doAdZone->ad_id = 1;
        $doAdZone->zone_id = $zoneId1;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $zoneId2 = DataGenerator::generateOne($doZones, true);
        $doAdZone->ad_id = 1;
        $doAdZone->zone_id = $zoneId2;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $zoneId3 = DataGenerator::generateOne($doZones, true);
        $doAdZone->ad_id = 1;
        $doAdZone->zone_id = $zoneId3;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $doAdZone->ad_id = 2;
        $doAdZone->zone_id = $zoneId2;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $doAdZone->ad_id = 2;
        $doAdZone->zone_id = $zoneId3;
        $doAdZone->link_type = 0;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $zoneId = DataGenerator::generateOne($doZones, true);
        $doAdZone->ad_id = 3;
        $doAdZone->zone_id = $zoneId1;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $zoneId4 = DataGenerator::generateOne($doZones, true);
        $zoneId = DataGenerator::generateOne($doZones, true);
        $doAdZone->ad_id = 3;
        $doAdZone->zone_id = $zoneId4;
        $doAdZone->link_type = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $aAdIds = [1, 2, 3];
        $result = $oDal->getAdZoneAssociationsByAds($aAdIds);
        $this->assertTrue(is_array($result));
        $this->assertEquals(3, count($result));
        $this->assertTrue(is_array($result[1]));
        $this->assertEquals(3, count($result[1]));
        $this->assertTrue(is_array($result[1][0]));
        $this->assertEquals(1, count($result[1][0]));
        $this->assertTrue(isset($result[1][0]['zone_id']));
        $this->assertEquals($zoneId1, $result[1][0]['zone_id']);
        $this->assertTrue(is_array($result[1][1]));
        $this->assertEquals(1, count($result[1][1]));
        $this->assertTrue(isset($result[1][1]['zone_id']));
        $this->assertEquals($zoneId2, $result[1][1]['zone_id']);
        $this->assertTrue(is_array($result[1][2]));
        $this->assertEquals(1, count($result[1][2]));
        $this->assertTrue(isset($result[1][2]['zone_id']));
        $this->assertEquals($zoneId3, $result[1][2]['zone_id']);
        $this->assertTrue(is_array($result[2]));
        $this->assertEquals(1, count($result[2]));
        $this->assertTrue(is_array($result[2][0]));
        $this->assertEquals(1, count($result[2][0]));
        $this->assertTrue(isset($result[2][0]['zone_id']));
        $this->assertEquals($zoneId2, $result[2][0]['zone_id']);
        $this->assertTrue(is_array($result[3]));
        $this->assertEquals(2, count($result[3]));
        $this->assertTrue(is_array($result[3][0]));
        $this->assertEquals(1, count($result[3][0]));
        $this->assertTrue(isset($result[3][0]['zone_id']));
        $this->assertEquals($zoneId1, $result[3][0]['zone_id']);
        $this->assertTrue(is_array($result[3][1]));
        $this->assertEquals(1, count($result[3][1]));
        $this->assertTrue(isset($result[3][1]['zone_id']));
        $this->assertEquals($zoneId4, $result[3][1]['zone_id']);
        DataGenerator::cleanUp();
    }
}
