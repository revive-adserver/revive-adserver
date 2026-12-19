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
use TestEnv;
use OA_DB;
use OA_Dal_Maintenance_Priority;
use Date;
use OA_Dal;
use DataGenerator;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
/**
 * A class for testing the getCampaignDeliveryToDate() method of the non-DB
 * specific OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_getCampaignDeliveryToDateTest extends TestCase
{
    /**
     * Method to test the getCampaignDeliveryToDate method.
     *
     * Requirements:
     * Test 1: Test correct results are returned with no data.
     * Test 2: Test correct results are returned with single data entry.
     * Test 3: Test correct results are returned with multiple data entries.
     *
     * @TODO Incomplete test!
     */
    public function testGetCampaignDeliveryToDate(): void
    {
        /**
         * @TODO Locate where clean up doesn't happen before this test, and fix!
         */
        TestEnv::restoreEnv();

        $conf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();

        $oNow = new Date();

        // Test 1
        $result = $oMaxDalMaintenance->getCampaignDeliveryToDate(1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(0, count($result));

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->activate_time = '2005-06-23 00:00:00';
        $doCampaigns->expire_time = '2005-06-25 23:59:59';
        $doCampaigns->priority = '1';
        $doCampaigns->views = 100;
        $doCampaigns->clicks = 200;
        $doCampaigns->conversions = 300;
        $doCampaigns->status = OA_ENTITY_STATUS_RUNNING;
        $doCampaigns->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idCampaign = DataGenerator::generateOne($doCampaigns, true);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $idCampaign;
        $doBanners->status = OA_ENTITY_STATUS_RUNNING;
        $doBanners->acls_updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $doBanners->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idBanner = DataGenerator::generateOne($doBanners);

        $doInterAd = OA_Dal::factoryDO('data_intermediate_ad');
        $doInterAd->operation_interval = 60;
        $doInterAd->operation_interval_id = 0;
        $doInterAd->ad_id = $idBanner;
        $doInterAd->creative_id = 0;
        $doInterAd->zone_id = 1;
        $doInterAd->requests = 500;
        $doInterAd->impressions = 475;
        $doInterAd->clicks = 25;
        $doInterAd->conversions = 5;
        $doInterAd->updated = $oNow->format('%Y-%m-%d %H:%M:%S');

        $doInterAd->interval_start = '2005-06-24 10:00:00';
        $doInterAd->interval_end = '2005-06-24 10:59:59';
        $idInterAd = DataGenerator::generateOne($doInterAd);

        $doInterAd->interval_start = '2005-06-24 11:00:00';
        $doInterAd->interval_end = '2005-06-24 11:59:59';
        $idInterAd = DataGenerator::generateOne($doInterAd);

        $result = $oMaxDalMaintenance->getCampaignDeliveryToDate(1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(1, count($result));
        $this->assertEquals(1, $result[0]['placement_id']);
        $this->assertEquals(1000, $result[0]['sum_requests']);
        $this->assertEquals(950, $result[0]['sum_views']);
        $this->assertEquals(50, $result[0]['sum_clicks']);
        $this->assertEquals(10, $result[0]['sum_conversions']);

        // Test 3
        DataGenerator::cleanUp();
    }
}
