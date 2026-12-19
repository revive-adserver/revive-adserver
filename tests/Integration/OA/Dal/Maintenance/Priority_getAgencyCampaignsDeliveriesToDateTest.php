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
use DataObjects_Campaigns;
use OA_Dal_Maintenance_Priority;
use DataGenerator;
use Date;
use OA_Dal;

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
class Priority_getAgencyCampaignsDeliveriesToDateTest extends TestCase
{
    public $idCampaign2;


    /**
     * Method to test the getAgencyCampaignsDeliveriesToDate method.
     *
     * Requirements:
     * Test 1: Test correct results are returned with no data.
     * Test 2: Test correct results are returned with single data entry.
     * Test 3: Test correct results are returned with multiple data entries.
     */
    public function testGetAgencyEcpmRemnantCampaignsDeliveriesToDate(): void
    {
        TestEnv::restoreEnv();

        $priority = DataObjects_Campaigns::PRIORITY_ECPM;
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();
        [$agencyId1, $agencyId2] = $this->_commonTest($oMaxDalMaintenance, $priority);

        // Check that there are no results for agency 1 (when checking ecpm deliveries)
        $result = $oMaxDalMaintenance->getAgencyEcpmRemnantCampaignsDeliveriesToDate($agencyId1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(0, count($result));

        // Check that results for agency 2 are the same (when checking ecpm deliveries)
        $result = $oMaxDalMaintenance->getAgencyEcpmRemnantCampaignsDeliveriesToDate($agencyId2);
        $this->_testResult($result);
        DataGenerator::cleanUp();
    }

    /**
     * Method to test the getAgencyEcpmContractCampaignsDeliveriesToDate method.
     *
     * Requirements:
     * Test 1: Test correct results are returned with no data.
     * Test 2: Test correct results are returned with single data entry.
     * Test 3: Test correct results are returned with multiple data entries.
     */
    public function testGetAgencyEcpmContractCampaignsDeliveriesToDate(): void
    {
        $priority = 7;
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();
        [$agencyId1, $agencyId2] = $this->_commonTest($oMaxDalMaintenance, $priority);

        // Check that there are no results for agency 1 (when checking ecpm deliveries)
        $result = $oMaxDalMaintenance->getAgencyEcpmContractCampaignsDeliveriesToDate($agencyId1, $priority);
        $this->assertTrue(is_array($result));
        $this->assertEquals(0, count($result));

        // Check that results for agency 2 are the same (when checking ecpm deliveries)
        $result = $oMaxDalMaintenance->getAgencyEcpmContractCampaignsDeliveriesToDate($agencyId2, $priority);
        $this->_testResult($result);
        DataGenerator::cleanUp();
    }

    public function _testResult($result)
    {
        $this->assertTrue(is_array($result));
        $this->assertEquals(1, count($result));
        foreach ($result as $id => $data) {
            $this->assertEquals($this->idCampaign2, $id);
        }
        $this->assertEquals(475, $result[$this->idCampaign2]['sum_impressions']);
        $this->assertEquals(25, $result[$this->idCampaign2]['sum_clicks']);
        $this->assertEquals(5, $result[$this->idCampaign2]['sum_conversions']);
    }

    public function _commonTest($oMaxDalMaintenance, $priority)
    {
        $oNow = new Date();


        $doClients = OA_Dal::factoryDO('clients');
        $idClient = DataGenerator::generateOne($doClients, true);
        $agencyId1 = DataGenerator::getReferenceId('agency');

        // Test 1
        $result = $oMaxDalMaintenance->getAgencyCampaignsDeliveriesToDate($agencyId1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(0, count($result));

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->status = OA_ENTITY_STATUS_RUNNING;
        $doCampaigns->clientid = $idClient;
        $oYesterday = new Date();
        $oYesterday->subtractSeconds(86400);
        $oTomorrow = new Date();
        $oTomorrow->addSeconds(86400);
        $doCampaigns->activate_time = $oYesterday->format('%Y-%m-%d %H:%M:%S');
        $doCampaigns->expire_time = $oTomorrow->format('%Y-%m-%d %H:%M:%S');
        $doCampaigns->priority = '1';
        $doCampaigns->views = 100;
        $doCampaigns->clicks = 200;
        $doCampaigns->conversions = 300;
        $doCampaigns->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $idCampaign = DataGenerator::generateOne($doCampaigns);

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
        $doInterAd->date_time = '2005-06-24 10:00:00';
        $doInterAd->interval_end = '2005-06-24 10:59:59';
        $idInterAd = DataGenerator::generateOne($doInterAd);

        $doInterAd->interval_start = '2005-06-24 11:00:00';
        $doInterAd->date_time = '2005-06-24 11:00:00';
        $doInterAd->interval_end = '2005-06-24 11:59:59';
        $idInterAd = DataGenerator::generateOne($doInterAd);

        $result = $oMaxDalMaintenance->getAgencyCampaignsDeliveriesToDate($agencyId1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(1, count($result));
        foreach ($result as $id => $data) {
            $this->assertEquals($idCampaign, $id);
        }
        $this->assertEquals(950, $result[$idCampaign]['sum_impressions']);
        $this->assertEquals(50, $result[$idCampaign]['sum_clicks']);
        $this->assertEquals(10, $result[$idCampaign]['sum_conversions']);

        // Test 3
        $doClients = OA_Dal::factoryDO('clients');
        $idClient2 = DataGenerator::generateOne($doClients, true);
        $agencyId2 = DataGenerator::getReferenceId('agency');

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $idClient2;
        $doCampaigns->priority = $priority;
        $doCampaigns->ecpm_enabled = 1;
        $doCampaigns->status = OA_ENTITY_STATUS_RUNNING;
        $doCampaigns->revenue_type = MAX_FINANCE_CPC;
        $this->idCampaign2 = DataGenerator::generateOne($doCampaigns);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $this->idCampaign2;
        $doBanners->status = OA_ENTITY_STATUS_RUNNING;
        $idBanner2 = DataGenerator::generateOne($doBanners);

        $doInterAd->ad_id = $idBanner2;
        $idInterAd = DataGenerator::generateOne($doInterAd);

        // Check that results for agency 1 are still the same
        $result = $oMaxDalMaintenance->getAgencyCampaignsDeliveriesToDate($agencyId1);
        $this->assertTrue(is_array($result));
        $this->assertEquals(1, count($result));
        foreach ($result as $id => $data) {
            $this->assertEquals($idCampaign, $id);
        }
        $this->assertEquals(950, $result[$idCampaign]['sum_impressions']);
        $this->assertEquals(50, $result[$idCampaign]['sum_clicks']);
        $this->assertEquals(10, $result[$idCampaign]['sum_conversions']);

        // Check results for agency 2
        $result = $oMaxDalMaintenance->getAgencyCampaignsDeliveriesToDate($agencyId2);
        $this->assertTrue(is_array($result));
        $this->assertEquals(1, count($result));
        foreach ($result as $id => $data) {
            $this->assertEquals($this->idCampaign2, $id);
        }
        $this->assertEquals(475, $result[$this->idCampaign2]['sum_impressions']);
        $this->assertEquals(25, $result[$this->idCampaign2]['sum_clicks']);
        $this->assertEquals(5, $result[$this->idCampaign2]['sum_conversions']);

        return [$agencyId1, $agencyId2];
    }
}
