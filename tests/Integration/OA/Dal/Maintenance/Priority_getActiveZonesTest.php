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
use OA_Dal;
use DataGenerator;
use Date;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
/**
 * A class for testing the getActiveZones() method of the non-DB specific
 * OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_getActiveZonesTest extends TestCase
{
    /**
     * The method to test the getActiveZones() method.
     */
    public function testGetActiveZones(): void
    {
        $oDal = new OA_Dal_Maintenance_Priority();


        // Add campaign
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = 'Active Campaign';
        $doCampaigns->status = OA_ENTITY_STATUS_RUNNING;
        $doCampaigns->priority = 9;
        $idCampaign = DataGenerator::generateOne($doCampaigns);

        // Test with no zones in the system
        $aResult = $oDal->getActiveZones();
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(0, count($aResult));

        // Test with two zones in the system, but with no banners linked
        $doZones = OA_Dal::factoryDO('zones');
        $oNow = new Date();
        $doZones->zonename = 'First Zone';
        $doZones->zonetype = 3;
        $doZones->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idZoneFirst = DataGenerator::generateOne($doZones);

        $doZones = OA_Dal::factoryDO('zones');
        $oNow = new Date();
        $doZones->zonename = 'Second Zone';
        $doZones->zonetype = 3;
        $doZones->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idZoneSecond = DataGenerator::generateOne($doZones);

        $aResult = $oDal->getActiveZones();
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(0, count($aResult));

        // Test with active and inactive banners in the system, but not linked
        $doBanners = OA_Dal::factoryDO('banners');
        $oNow = new Date();
        $doBanners->status = OA_ENTITY_STATUS_RUNNING;
        $doBanners->campaignid = $idCampaign;
        $doBanners->acls_updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $doBanners->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idBannerActive = DataGenerator::generateOne($doBanners, true);

        $doBanners = OA_Dal::factoryDO('banners');
        $oNow = new Date();
        $doBanners->status = OA_ENTITY_STATUS_INACTIVE;
        $doBanners->campaignid = $idCampaign;
        $doBanners->acls_updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $doBanners->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idBannerInactive = DataGenerator::generateOne($doBanners, true);

        $aResult = $oDal->getActiveZones();
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(0, count($aResult));

        // Link the active and inactive banners to different zones, and
        // check only the active zone is returned
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $idBannerActive;
        $doAdZone->zone_id = $idZoneFirst;
        $doAdZone->priority = 0;
        $doAdZone->link_type = 1;
        $doAdZone->priority_factor = 1;
        $doAdZone->to_be_delivered = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $idBannerInactive;
        $doAdZone->zone_id = $idZoneSecond;
        $doAdZone->priority = 0;
        $doAdZone->link_type = 1;
        $doAdZone->priority_factor = 1;
        $doAdZone->to_be_delivered = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $aResult = $oDal->getActiveZones();
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(1, count($aResult));
        $aZone = $aResult[0];
        $this->assertTrue(array_key_exists('zoneid', $aZone));
        $this->assertTrue(array_key_exists('zonename', $aZone));
        $this->assertTrue(array_key_exists('zonetype', $aZone));
        $this->assertEquals($aZone['zoneid'], $idZoneFirst);
        $this->assertEquals('First Zone', $aZone['zonename']);
        $this->assertEquals(3, $aZone['zonetype']);

        // Now link the active banner to the second zone, and check
        // both zones are returned
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $idBannerActive;
        $doAdZone->zone_id = $idZoneSecond;
        $doAdZone->priority = 0;
        $doAdZone->link_type = 1;
        $doAdZone->priority_factor = 1;
        $doAdZone->to_be_delivered = 1;
        $idAdZone = DataGenerator::generateOne($doAdZone);

        $aResult = $oDal->getActiveZones();
        $this->assertTrue(is_array($aResult));
        $this->assertEquals(2, count($aResult));
        $aZone = $aResult[0];
        $this->assertTrue(array_key_exists('zoneid', $aZone));
        $this->assertTrue(array_key_exists('zonename', $aZone));
        $this->assertTrue(array_key_exists('zonetype', $aZone));
        $this->assertEquals($aZone['zoneid'], $idZoneFirst);
        $this->assertEquals('First Zone', $aZone['zonename']);
        $this->assertEquals(3, $aZone['zonetype']);
        $aZone = $aResult[1];
        $this->assertTrue(array_key_exists('zoneid', $aZone));
        $this->assertTrue(array_key_exists('zonename', $aZone));
        $this->assertTrue(array_key_exists('zonetype', $aZone));
        $this->assertEquals($aZone['zoneid'], $idZoneSecond);
        $this->assertEquals('Second Zone', $aZone['zonename']);
        $this->assertEquals(3, $aZone['zonetype']);

        DataGenerator::cleanUp();
    }
}
