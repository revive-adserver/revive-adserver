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

namespace RV\Tests\Unit\OA\Maintenance\Priority\AdServer\Task;

use MAX_Dal_Entities;
use MDB2_Driver_Common;
use OA_Dal_Maintenance_Priority;
use OA_DB_Table_Priority;
use OA_Maintenance_Priority_Ad;
use OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions;
use OA_ServiceLocator;
use OX_Maintenance_Priority_Campaign;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Maintenance/Priority/Ad.php';
require_once MAX_PATH . '/lib/OA/Maintenance/Priority/AdServer/Task/AllocateZoneImpressions.php';
require_once MAX_PATH . '/lib/OA/ServiceLocator.php';
require_once MAX_PATH . '/lib/pear/Date.php';
/**
 * A class for testing the Maintenance_Priority_AdServer_AdvertisementZoneImpressionAllocation class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class AllocateZoneImpressionsTest extends TestCase
{
    protected function setUp(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oDBh = $this->createMock(MDB2_Driver_Common::class);
        $oDBh->method('quoteIdentifier')->willReturn('qTbl');
        $oMaxDalEntites = $this->createMock(MAX_Dal_Entities::class);
        $oServiceLocator->register('MAX_Dal_Entities', $oMaxDalEntites);
        $oMaxDalMaintenancePriority = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oMaxDalMaintenancePriority->method('_getDbConnection')->willReturn($oDBh);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oMaxDalMaintenancePriority);
        $oTable = $this->createMock(OA_DB_Table_Priority::class);
        $oServiceLocator->register('OA_DB_Table_Priority', $oTable);
    }

    /**
     * A method to be called after every test to remove the
     * mocked data access layers from the service locator.
     *
     */
    protected function tearDown(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->remove('MAX_Dal_Entities');
        $oServiceLocator->remove('OA_Dal_Maintenance_Priority');
        $oServiceLocator->remove('OA_DB_Table_Priority');
    }

    /**
     * A method to test the _setZoneForecasts() method.
     *
     * Test 1: Test that both arrays used to store zone impression data are
     *         correctly stored when no zone impression forecast data is
     *         returned from the data access layer.
     * Test 2: Test that both arrays used to store zone impression data are
     *         correctly stored when zone impression forecast data is
     *         returned from the data access layer.
     */
    public function test_setZoneForecasts(): void
    {
        // Prepare the DAL return values for the tests
        $oServiceLocator = OA_ServiceLocator::instance();
        $oDal = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oDal, 'getZonesForecastsForAllZones', [[null, []], [null, [1 => 5, 2 => 7, 9 => 9]]]);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Prepare the OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions object for testing
        $oAllocateZoneImpressions = new OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions();

        // Test 1
        $oAllocateZoneImpressions->_setZoneForecasts();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAvailableForecastZoneImpressions));
        $this->assertTrue(empty($oAllocateZoneImpressions->aAvailableForecastZoneImpressions));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aOverSubscribedZones));
        $this->assertTrue(empty($oAllocateZoneImpressions->aOverSubscribedZones));

        // Test 2
        $oAllocateZoneImpressions->_setZoneForecasts();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAvailableForecastZoneImpressions));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAvailableForecastZoneImpressions));
        $this->assertEquals(3, count($oAllocateZoneImpressions->aAvailableForecastZoneImpressions));
        $this->assertEquals(5, $oAllocateZoneImpressions->aAvailableForecastZoneImpressions[1]);
        $this->assertEquals(7, $oAllocateZoneImpressions->aAvailableForecastZoneImpressions[2]);
        $this->assertEquals(9, $oAllocateZoneImpressions->aAvailableForecastZoneImpressions[9]);
        $this->assertTrue(is_array($oAllocateZoneImpressions->aOverSubscribedZones));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aOverSubscribedZones));
        $this->assertEquals(3, count($oAllocateZoneImpressions->aOverSubscribedZones));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aOverSubscribedZones[1]));
        $this->assertEquals(1, $oAllocateZoneImpressions->aOverSubscribedZones[1]['zoneId']);
        $this->assertEquals(5, $oAllocateZoneImpressions->aOverSubscribedZones[1]['availableImpressions']);
        $this->assertEquals(0, $oAllocateZoneImpressions->aOverSubscribedZones[1]['desiredImpressions']);
        $this->assertTrue(!empty($oAllocateZoneImpressions->aOverSubscribedZones[1]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aOverSubscribedZones[2]));
        $this->assertEquals(2, $oAllocateZoneImpressions->aOverSubscribedZones[2]['zoneId']);
        $this->assertEquals(7, $oAllocateZoneImpressions->aOverSubscribedZones[2]['availableImpressions']);
        $this->assertEquals(0, $oAllocateZoneImpressions->aOverSubscribedZones[2]['desiredImpressions']);
        $this->assertTrue(!empty($oAllocateZoneImpressions->aOverSubscribedZones[2]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aOverSubscribedZones[9]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aOverSubscribedZones[9]));
        $this->assertEquals(9, $oAllocateZoneImpressions->aOverSubscribedZones[9]['zoneId']);
        $this->assertEquals(9, $oAllocateZoneImpressions->aOverSubscribedZones[9]['availableImpressions']);
        $this->assertEquals(0, $oAllocateZoneImpressions->aOverSubscribedZones[9]['desiredImpressions']);
    }

    /**
     * A method to test the _getAllCampaigns() method.
     *
     * Test 1: Test with no campaigns returned from the DAL.
     * Test 2: Test with campaigns in the DAL.
     */
    public function test_getAllCampaigns(): void
    {
        // Prepare the DAL return values for the tests
        $oServiceLocator = OA_ServiceLocator::instance();
        $oDal = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oDal, 'getCampaigns', [[null, []], [null, [
            new OX_Maintenance_Priority_Campaign([
                'campaignid' => 1,
                'views' => 1000,
                'clicks' => 0,
                'conversions' => 0,
                'expire_time' => '2006-01-27',
                'target_impression' => 0,
                'target_click' => 0,
                'target_conversion' => 0,
                'priority' => 5,
            ]),
            new OX_Maintenance_Priority_Campaign([
                'campaignid' => 2,
                'views' => 0,
                'clicks' => 0,
                'conversions' => 0,
                'target_impression' => 1000,
                'target_click' => 0,
                'target_conversion' => 0,
                'priority' => 4,
            ]),
        ]]]);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Prepare the OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions object for testing
        $oAllocateZoneImpressions = new OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions();

        // Test 1
        $aCampaigns = $oAllocateZoneImpressions->_getAllCampaigns();
        $this->assertTrue(is_array($aCampaigns));
        $this->assertTrue(empty($aCampaigns));

        // Test 2
        $aCampaigns = $oAllocateZoneImpressions->_getAllCampaigns();
        $this->assertTrue(is_array($aCampaigns));
        $this->assertTrue(!empty($aCampaigns));
        $this->assertEquals(2, count($aCampaigns));
        $this->assertInstanceOf(OX_Maintenance_Priority_Campaign::class, $aCampaigns[0]);
        $this->assertEquals(1, $aCampaigns[0]->id);
        $this->assertEquals(1000, $aCampaigns[0]->impressionTargetTotal);
        $this->assertEquals(0, $aCampaigns[0]->clickTargetTotal);
        $this->assertEquals(0, $aCampaigns[0]->conversionTargetTotal);
        $this->assertEquals(0, $aCampaigns[0]->impressionTargetDaily);
        $this->assertEquals(0, $aCampaigns[0]->clickTargetDaily);
        $this->assertEquals(0, $aCampaigns[0]->conversionTargetDaily);
        $this->assertEquals(5, $aCampaigns[0]->priority);
        $this->assertInstanceOf(OX_Maintenance_Priority_Campaign::class, $aCampaigns[1]);
        $this->assertEquals(2, $aCampaigns[1]->id);
        $this->assertEquals(0, $aCampaigns[1]->impressionTargetTotal);
        $this->assertEquals(0, $aCampaigns[1]->clickTargetTotal);
        $this->assertEquals(0, $aCampaigns[1]->conversionTargetTotal);
        $this->assertEquals(1000, $aCampaigns[1]->impressionTargetDaily);
        $this->assertEquals(0, $aCampaigns[1]->clickTargetDaily);
        $this->assertEquals(0, $aCampaigns[1]->conversionTargetDaily);
        $this->assertEquals(4, $aCampaigns[1]->priority);
    }

    /**
     * A method to test the _setRequiredImpressions() method.
     *
     * Test 1: Test with an empty array passed in.
     * Test 2: Test with an array of Adverts passed in, but no required impressions set
     *         in the database.
     * Test 3: Test with an array of Adverts passed in, and required impressions set
     *         in the database.
     */
    public function test_setRequiredImpressions(): void
    {
        // Prepare the DAL return values for the tests
        $oServiceLocator = OA_ServiceLocator::instance();
        $oDal = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oDal, 'getRequiredAdImpressions', [[null, []], [null, [1 => 1, 3 => 10]]]);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Prepare the OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions object for testing
        $oAllocateZoneImpressions = new OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions();

        // Test 1
        $aAdverts = [];
        $oAllocateZoneImpressions->_setRequiredImpressions($aAdverts);
        $this->assertTrue(is_array($aAdverts));
        $this->assertTrue(empty($aAdverts));

        // Test 2
        $aAdverts = [];
        $aAdParams = [
            'ad_id' => 1,
            'status' => OA_ENTITY_STATUS_RUNNING,
            'type' => 'sql',
            'weight' => 1,
        ];
        $oAd = new OA_Maintenance_Priority_Ad($aAdParams);
        $aAdverts[] = $oAd;
        $aAdParams = [
            'ad_id' => 2,
            'status' => OA_ENTITY_STATUS_RUNNING,
            'type' => 'sql',
            'weight' => 1,
        ];
        $oAd = new OA_Maintenance_Priority_Ad($aAdParams);
        $aAdverts[] = $oAd;
        $aAdParams = [
            'ad_id' => 3,
            'status' => OA_ENTITY_STATUS_RUNNING,
            'type' => 'sql',
            'weight' => 1,
        ];
        $oAd = new OA_Maintenance_Priority_Ad($aAdParams);
        $aAdverts[] = $oAd;
        $oAllocateZoneImpressions->_setRequiredImpressions($aAdverts);
        $this->assertTrue(is_array($aAdverts));
        $this->assertTrue(!empty($aAdverts));
        $this->assertEquals(3, count($aAdverts));
        $this->assertTrue(isset($aAdverts[0]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $aAdverts[0]);
        $this->assertEquals(1, $aAdverts[0]->id);
        $this->assertEquals(0, $aAdverts[0]->requiredImpressions);
        $this->assertTrue(isset($aAdverts[1]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $aAdverts[1]);
        $this->assertEquals(2, $aAdverts[1]->id);
        $this->assertEquals(0, $aAdverts[1]->requiredImpressions);
        $this->assertTrue(isset($aAdverts[2]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $aAdverts[2]);
        $this->assertEquals(3, $aAdverts[2]->id);
        $this->assertEquals(0, $aAdverts[2]->requiredImpressions);

        // Test 3
        $oAllocateZoneImpressions->_setRequiredImpressions($aAdverts);
        $this->assertTrue(is_array($aAdverts));
        $this->assertTrue(!empty($aAdverts));
        $this->assertEquals(3, count($aAdverts));
        $this->assertTrue(isset($aAdverts[0]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $aAdverts[0]);
        $this->assertEquals(1, $aAdverts[0]->id);
        $this->assertEquals(1, $aAdverts[0]->requiredImpressions);
        $this->assertTrue(isset($aAdverts[1]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $aAdverts[1]);
        $this->assertEquals(2, $aAdverts[1]->id);
        $this->assertEquals(0, $aAdverts[1]->requiredImpressions);
        $this->assertTrue(isset($aAdverts[2]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $aAdverts[2]);
        $this->assertEquals(3, $aAdverts[2]->id);
        $this->assertEquals(10, $aAdverts[2]->requiredImpressions);
    }

    /**
     * A method to test the _setCampaigns() method.
     *
     * Test 1: Run a combination test of the tests used in testing the
     *         _getAllCampaigns() and _setRequiredImpressions() method
     *         tests above, and ensure that the methods work when used
     *         together.
     */
    public function test_setCampaigns(): void
    {
        // Prepare the DAL return values for the tests
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalMaintenancePriority = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oMaxDalMaintenancePriority, 'getCampaigns', [[null, [
            new OX_Maintenance_Priority_Campaign([
                'campaignid' => 1,
                'views' => 1000,
                'clicks' => 0,
                'conversions' => 0,
                'expire_time' => '2006-01-27',
                'target_impression' => 0,
                'target_click' => 0,
                'target_conversion' => 0,
                'priority' => 5,
            ]),
            new OX_Maintenance_Priority_Campaign([
                'campaignid' => 2,
                'views' => 0,
                'clicks' => 0,
                'conversions' => 0,
                'target_impression' => 1000,
                'target_click' => 0,
                'target_conversion' => 0,
                'priority' => 4,
            ]),
        ]]]);
        $this->expectCalls($oMaxDalMaintenancePriority, 'getRequiredAdImpressions', [[null, [1 => 1, 2 => 9]], [null, [3 => 5, 4 => 0]]]);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oMaxDalMaintenancePriority);

        $oMaxDalEntities = &$oServiceLocator->get('MAX_Dal_Entities');
        $aAdsByCampaignId = [
            1 => [
                [
                    'ad_id' => 1,
                    'type' => 'web',
                    'weight' => 1,
                    'status' => OA_ENTITY_STATUS_RUNNING,
                ],
                [
                    'ad_id' => 2,
                    'type' => 'web',
                    'weight' => 1,
                    'status' => OA_ENTITY_STATUS_RUNNING,
                ],
            ],
            2 => [
                [
                    'ad_id' => 3,
                    'type' => 'web',
                    'weight' => 1,
                    'status' => OA_ENTITY_STATUS_RUNNING,
                ],
                [
                    'ad_id' => 4,
                    'type' => 'web',
                    'weight' => 2,
                    'status' => OA_ENTITY_STATUS_AWAITING,
                ],
            ],
        ];
        $oMaxDalEntities->expects($this->exactly(2))
            ->method('getAdsByCampaignId')
            ->willReturnCallback(fn ($campaignId) => $aAdsByCampaignId[$campaignId] ?? null);
        $oServiceLocator->register('MAX_Dal_Entities', $oMaxDalEntities);

        // Prepare the OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions object for testing
        $oAllocateZoneImpressions = new OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions();

        // Test 1
        $oAllocateZoneImpressions->_setCampaigns();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aCampaigns));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aCampaigns));
        $this->assertEquals(2, count($oAllocateZoneImpressions->aCampaigns));
        $this->assertInstanceOf(OX_Maintenance_Priority_Campaign::class, $oAllocateZoneImpressions->aCampaigns[0]);
        $this->assertEquals(1, $oAllocateZoneImpressions->aCampaigns[0]->id);
        $this->assertEquals(1000, $oAllocateZoneImpressions->aCampaigns[0]->impressionTargetTotal);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[0]->clickTargetTotal);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[0]->conversionTargetTotal);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[0]->impressionTargetDaily);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[0]->clickTargetDaily);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[0]->conversionTargetDaily);
        $this->assertEquals(5, $oAllocateZoneImpressions->aCampaigns[0]->priority);

        $this->assertTrue(is_array($oAllocateZoneImpressions->aCampaigns[0]->aAds));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aCampaigns[0]->aAds));
        $this->assertEquals(2, count($oAllocateZoneImpressions->aCampaigns[0]->aAds));
        $this->assertTrue(isset($oAllocateZoneImpressions->aCampaigns[0]->aAds[0]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $oAllocateZoneImpressions->aCampaigns[0]->aAds[0]);
        $this->assertEquals(1, $oAllocateZoneImpressions->aCampaigns[0]->aAds[0]->id);
        $this->assertEquals(1, $oAllocateZoneImpressions->aCampaigns[0]->aAds[0]->requiredImpressions);
        $this->assertTrue(isset($oAllocateZoneImpressions->aCampaigns[0]->aAds[1]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $oAllocateZoneImpressions->aCampaigns[0]->aAds[1]);
        $this->assertEquals(2, $oAllocateZoneImpressions->aCampaigns[0]->aAds[1]->id);
        $this->assertEquals(9, $oAllocateZoneImpressions->aCampaigns[0]->aAds[1]->requiredImpressions);

        $this->assertInstanceOf(OX_Maintenance_Priority_Campaign::class, $oAllocateZoneImpressions->aCampaigns[1]);
        $this->assertEquals(2, $oAllocateZoneImpressions->aCampaigns[1]->id);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[1]->impressionTargetTotal);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[1]->clickTargetTotal);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[1]->conversionTargetTotal);
        $this->assertEquals(1000, $oAllocateZoneImpressions->aCampaigns[1]->impressionTargetDaily);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[1]->clickTargetDaily);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[1]->conversionTargetDaily);
        $this->assertEquals(4, $oAllocateZoneImpressions->aCampaigns[1]->priority);

        $this->assertTrue(is_array($oAllocateZoneImpressions->aCampaigns[1]->aAds));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aCampaigns[1]->aAds));
        $this->assertEquals(2, count($oAllocateZoneImpressions->aCampaigns[1]->aAds));
        $this->assertTrue(isset($oAllocateZoneImpressions->aCampaigns[1]->aAds[0]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $oAllocateZoneImpressions->aCampaigns[1]->aAds[0]);
        $this->assertEquals(3, $oAllocateZoneImpressions->aCampaigns[1]->aAds[0]->id);
        $this->assertEquals(5, $oAllocateZoneImpressions->aCampaigns[1]->aAds[0]->requiredImpressions);
        $this->assertTrue(isset($oAllocateZoneImpressions->aCampaigns[1]->aAds[1]));
        $this->assertInstanceOf(OA_Maintenance_Priority_Ad::class, $oAllocateZoneImpressions->aCampaigns[1]->aAds[1]);
        $this->assertEquals(4, $oAllocateZoneImpressions->aCampaigns[1]->aAds[1]->id);
        $this->assertEquals(0, $oAllocateZoneImpressions->aCampaigns[1]->aAds[1]->requiredImpressions);
    }

    /**
     * A method to test the _setAdZoneAssociations() method.
     *
     * Test 1: Test with no Campaigns set in the OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions object.
     * Test 2: Test with a Campaign, but no Advert objects.
     * Test 3: Test with a Campaign and Advert objects, but no ad/zone associations.
     * Test 4: Test with a Campaign and Advert objects, and ad/zone associations.
     */
    public function test_setAdZoneAssociations(): void
    {
        // Prepare the DAL return values for the tests
        $oServiceLocator = OA_ServiceLocator::instance();
        $oDal = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oDal, 'getAdZoneAssociationsByAds', [[null, []], [null, [
            1 => [
                ['zone_id' => 5],
                ['zone_id' => 6],
                ['zone_id' => 7],
            ],
            2 => [
                ['zone_id' => 5],
            ],
        ]]]);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oDal);

        // Prepare the OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions object for testing
        $oAllocateZoneImpressions = new OA_Maintenance_Priority_AdServer_Task_AllocateZoneImpressions();

        // Test 1
        $oAllocateZoneImpressions->_setAdZoneAssociations();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations));
        $this->assertTrue(empty($oAllocateZoneImpressions->aAdZoneAssociations));

        // Test 2
        $oCampaign = new OX_Maintenance_Priority_Campaign(
            [
                'campaignid' => 1,
                'views' => 1000,
                'clicks' => 0,
                'conversions' => 0,
                'expire_time' => '2006-01-27 23:59:59',
                'target_impression' => 0,
                'target_click' => 0,
                'target_conversion' => 0,
                'priority' => 5,
            ],
        );
        $oAllocateZoneImpressions->aCampaigns[] = $oCampaign;
        $oAllocateZoneImpressions->_setAdZoneAssociations();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations));
        $this->assertTrue(empty($oAllocateZoneImpressions->aAdZoneAssociations));

        // Test 3
        $aAdverts = [];
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 1]);
        $aAdverts[] = $oAd;
        $oAd = new OA_Maintenance_Priority_Ad(['ad_id' => 2]);
        $aAdverts[] = $oAd;
        $oAllocateZoneImpressions->aCampaigns[0]->aAds = $aAdverts;
        $oAllocateZoneImpressions->_setAdZoneAssociations();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations));
        $this->assertTrue(empty($oAllocateZoneImpressions->aAdZoneAssociations));

        // Test 4
        $oAllocateZoneImpressions->_setAdZoneAssociations();
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations));
        $this->assertEquals(1, count($oAllocateZoneImpressions->aAdZoneAssociations));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1][1]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1][1]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1][0]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1][1][0]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1][1][0]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1][0]['zone_id']));
        $this->assertEquals(5, $oAllocateZoneImpressions->aAdZoneAssociations[1][1][0]['zone_id']);
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1][1]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1][1][1]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1][1][1]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1][1]['zone_id']));
        $this->assertEquals(6, $oAllocateZoneImpressions->aAdZoneAssociations[1][1][1]['zone_id']);
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1][2]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1][1][2]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1][1][2]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][1][2]['zone_id']));
        $this->assertEquals(7, $oAllocateZoneImpressions->aAdZoneAssociations[1][1][2]['zone_id']);
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][2]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1][2]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1][2]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][2][0]));
        $this->assertTrue(is_array($oAllocateZoneImpressions->aAdZoneAssociations[1][2][0]));
        $this->assertTrue(!empty($oAllocateZoneImpressions->aAdZoneAssociations[1][2][0]));
        $this->assertTrue(isset($oAllocateZoneImpressions->aAdZoneAssociations[1][2][0]['zone_id']));
        $this->assertEquals(5, $oAllocateZoneImpressions->aAdZoneAssociations[1][2][0]['zone_id']);
    }
}
