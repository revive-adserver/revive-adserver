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

namespace RV\Tests\Unit\OX\Maintenance\Priority;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_ServiceLocator;
use MAX_Dal_Entities;
use OA_Dal_Maintenance_Priority;
use OX_Maintenance_Priority_Campaign;
use PEAR_Error;
use RuntimeException;

require_once MAX_PATH . '/lib/OX/Maintenance/Priority/Campaign.php';
/**
 * A class for testing the OX_Maintenance_Priority_Campaign class.
 *
 * @package    OpenXMaintenance
 * @subpackage TestSuite
 */
#[Group('mtp')]
class CampaignTest extends TestCase
{
    protected function setUp(): void
    {
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalEntities = $this->createMock(MAX_Dal_Entities::class);
        $oServiceLocator->register('MAX_Dal_Entities', $oMaxDalEntities);
        $oMaxDalMaintenancePriority = $this->createMock(OA_Dal_Maintenance_Priority::class);
        $oServiceLocator->register('OA_Dal_Maintenance_Priority', $oMaxDalMaintenancePriority);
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
    }

    /**
     * A method to test the OX_Maintenance_Priority_Campaign() method.
     *
     * Requirements:
     * Test 1: Test with invalid input and ensure the _abort() method is called.
     * Test 2: Test with the "old" values, and ensure they are correctly set.
     * Test 3: Test with the "new" values, and ensure they are correctly set.
     */
    public function testOX_Maintenance_Priority_Campaign(): void
    {
        // Test 1
        $aParams = 'foo';
        $this->assertAbortIsCalled($aParams);

        $aParams = [];
        $this->assertAbortIsCalled($aParams);

        $aParams = ['campaign_id' => 'foo'];
        $this->assertAbortIsCalled($aParams);

        $aParams = ['priority' => 5];
        $this->assertAbortIsCalled($aParams);

        // Test 2
        $aParams = [
            'campaignid' => 1,
            'activate_time' => '2005-01-01',
            'expire_time' => '2005-01-31',
            'views' => 1000000,
            'clicks' => 100000,
            'conversions' => 1000,
            'target_impression' => 2,
            'target_click' => 3,
            'target_conversion' => 4,
            'priority' => 5,
        ];
        $oCampaign = new OX_Maintenance_Priority_Campaign($aParams);
        $this->assertEquals(1, $oCampaign->id);
        $this->assertEquals('2005-01-01', $oCampaign->activateTime);
        $this->assertEquals('2005-01-31', $oCampaign->expireTime);
        $this->assertEquals(1000000, $oCampaign->impressionTargetTotal);
        $this->assertEquals(100000, $oCampaign->clickTargetTotal);
        $this->assertEquals(1000, $oCampaign->conversionTargetTotal);
        $this->assertEquals(2, $oCampaign->impressionTargetDaily);
        $this->assertEquals(3, $oCampaign->clickTargetDaily);
        $this->assertEquals(4, $oCampaign->conversionTargetDaily);
        $this->assertEquals(5, $oCampaign->priority);

        // Test 3
        $aParams = [
            'campaignid' => 1,
            'activate_time' => '2005-01-01',
            'expire_time' => '2005-01-31',
            'impression_target_total' => 1000000,
            'click_target_total' => 100000,
            'conversion_target_total' => 1000,
            'impression_target_daily' => 2,
            'click_target_daily' => 3,
            'conversion_target_daily' => 4,
            'priority' => 5,
        ];
        $oCampaign = new OX_Maintenance_Priority_Campaign($aParams);
        $this->assertEquals(1, $oCampaign->id);
        $this->assertEquals('2005-01-01', $oCampaign->activateTime);
        $this->assertEquals('2005-01-31', $oCampaign->expireTime);
        $this->assertEquals(1000000, $oCampaign->impressionTargetTotal);
        $this->assertEquals(100000, $oCampaign->clickTargetTotal);
        $this->assertEquals(1000, $oCampaign->conversionTargetTotal);
        $this->assertEquals(2, $oCampaign->impressionTargetDaily);
        $this->assertEquals(3, $oCampaign->clickTargetDaily);
        $this->assertEquals(4, $oCampaign->conversionTargetDaily);
        $this->assertEquals(5, $oCampaign->priority);
    }

    /**
     * A method to test the setAdverts() method.
     *
     * Requirements:
     * Test 1: Test with error getting the ads from the database, and
     *         ensure the aAds array remains empty.
     * Test 2: Test with no children ads in the database, and ensure
     *         the aAds array remains empty.
     * Test 3: Test with children ads in the database, and ensure that
     *         the correct entities are created for these ads in the
     *         aAds array.
     */
    public function testSetAdverts(): void
    {
        $oError = new PEAR_Error();
        $aAds = [
            1 => ['ad_id' => 1, 'type' => 'sql', 'weight' => 2, 'status' => OA_ENTITY_STATUS_RUNNING, ],
            2 => ['ad_id' => 2, 'type' => 'gif', 'weight' => 1, 'status' => OA_ENTITY_STATUS_RUNNING, ],
            3 => ['ad_id' => 3, 'type' => 'sql', 'weight' => 2, 'status' => OA_ENTITY_STATUS_RUNNING, ],
            5 => ['ad_id' => 5, 'type' => 'gif', 'weight' => 3, 'status' => OA_ENTITY_STATUS_AWAITING, ],
        ];
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalEntities = $oServiceLocator->get('MAX_Dal_Entities');
        $this->expectCalls($oMaxDalEntities, 'getAdsByCampaignId', [[[1], $oError], [[1], null], [[1], $aAds]]);

        // Test 1
        $aParams = ['campaignid' => 1];
        $oCampaign = new OX_Maintenance_Priority_Campaign($aParams);
        $this->assertTrue(is_array($oCampaign->aAds));
        $this->assertEquals(0, count($oCampaign->aAds));
        $oCampaign->setAdverts();
        $this->assertTrue(is_array($oCampaign->aAds));
        $this->assertEquals(0, count($oCampaign->aAds));

        // Test 2
        $aParams = ['campaignid' => 1];
        $oCampaign = new OX_Maintenance_Priority_Campaign($aParams);
        $this->assertTrue(is_array($oCampaign->aAds));
        $this->assertEquals(0, count($oCampaign->aAds));
        $oCampaign->setAdverts();
        $this->assertTrue(is_array($oCampaign->aAds));
        $this->assertEquals(0, count($oCampaign->aAds));

        // Test 3
        $this->assertTrue(is_array($oCampaign->aAds));
        $this->assertEquals(0, count($oCampaign->aAds));
        $oCampaign->setAdverts();
        $this->assertTrue(is_array($oCampaign->aAds));
        $this->assertEquals(4, count($oCampaign->aAds));
        $this->assertTrue(is_a($oCampaign->aAds[1], 'OA_Maintenance_Priority_Ad'));
        $this->assertTrue(is_a($oCampaign->aAds[2], 'OA_Maintenance_Priority_Ad'));
        $this->assertTrue(is_a($oCampaign->aAds[3], 'OA_Maintenance_Priority_Ad'));
        $this->assertTrue(is_a($oCampaign->aAds[5], 'OA_Maintenance_Priority_Ad'));
    }

    /**
     * A method to test the setSummaryStatisticsToDate() method.
     *
     * Requirements:
     * Test 1: Test with no delivery to date in the database, and ensure that
     *         zero is set for all delivery values.
     * Test 2: Test with delivery to date in the database, and ensure the values
     *         are correctly stored.
     */
    public function testSetSummaryStatisticsToDate(): void
    {
        $aCampaignStats = [
            'advertiser_id' => 1,
            'campaign_id' => 1,
            'name' => 'Campaign name',
            'active' => 't',
            'num_children' => 1,
            'sum_requests' => 100,
            'sum_views' => 99,
            'sum_clicks' => 5,
            'sum_conversions' => 1,
        ];
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalMaintenancePriority = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oMaxDalMaintenancePriority, 'getCampaignStats', [[[1, false], null], [[1, false], $aCampaignStats]]);

        // Test 1
        $aParams = ['campaignid' => 1];
        $oCampaign = new OX_Maintenance_Priority_Campaign($aParams);
        $this->assertNull($oCampaign->deliveredRequests);
        $this->assertNull($oCampaign->deliveredImpressions);
        $this->assertNull($oCampaign->deliveredClicks);
        $this->assertNull($oCampaign->deliveredConversions);
        $oCampaign->setSummaryStatisticsToDate();
        $this->assertEquals(0, $oCampaign->deliveredRequests);
        $this->assertEquals(0, $oCampaign->deliveredImpressions);
        $this->assertEquals(0, $oCampaign->deliveredClicks);
        $this->assertEquals(0, $oCampaign->deliveredConversions);

        // Test 2
        $oCampaign->setSummaryStatisticsToDate();
        $this->assertEquals(100, $oCampaign->deliveredRequests);
        $this->assertEquals(99, $oCampaign->deliveredImpressions);
        $this->assertEquals(5, $oCampaign->deliveredClicks);
        $this->assertEquals(1, $oCampaign->deliveredConversions);
    }

    /**
     * A method to test the setSummaryStatisticsToday() method.
     *
     * Requirements:
     * Test 1: Test with no delivery today in the database, and ensure that
     *         zero is set for all delivery values.
     * Test 2: Test with delivery today in the database, and ensure the values
     *         are correctly stored.
     */
    public function testSetSummaryStatisticsToday(): void
    {
        $aCampaignStats = [
            'advertiser_id' => 1,
            'campaign_id' => 1,
            'name' => 'Campaign Name',
            'active' => 't',
            'num_children' => 1,
            'sum_requests' => 100,
            'sum_views' => 99,
            'sum_clicks' => 5,
            'sum_conversions' => 1,
        ];
        $oServiceLocator = OA_ServiceLocator::instance();
        $oMaxDalMaintenancePriority = $oServiceLocator->get('OA_Dal_Maintenance_Priority');
        $this->expectCalls($oMaxDalMaintenancePriority, 'getCampaignStats', [[[1, true, '2006-11-10'], null], [[1, true, '2006-11-10'], $aCampaignStats]]);

        // Test 1
        $aParams = ['campaignid' => 1];
        $oCampaign = new OX_Maintenance_Priority_Campaign($aParams);
        $this->assertNull($oCampaign->deliveredRequests);
        $this->assertNull($oCampaign->deliveredImpressions);
        $this->assertNull($oCampaign->deliveredClicks);
        $this->assertNull($oCampaign->deliveredConversions);
        $oCampaign->setSummaryStatisticsToday('2006-11-10');
        $this->assertEquals(0, $oCampaign->deliveredRequests);
        $this->assertEquals(0, $oCampaign->deliveredImpressions);
        $this->assertEquals(0, $oCampaign->deliveredClicks);
        $this->assertEquals(0, $oCampaign->deliveredConversions);

        // Test 2
        $oCampaign->setSummaryStatisticsToday('2006-11-10');
        $this->assertEquals(100, $oCampaign->deliveredRequests);
        $this->assertEquals(99, $oCampaign->deliveredImpressions);
        $this->assertEquals(5, $oCampaign->deliveredClicks);
        $this->assertEquals(1, $oCampaign->deliveredConversions);
    }

    private function assertAbortIsCalled(mixed $aParams): void
    {
        $oMaxEntityAd = null;

        try {
            $oMaxEntityAd = new OX_Maintenance_Priority_Campaign($aParams);
        } catch (RuntimeException) {
        }

        $this->assertNull($oMaxEntityAd);
    }
}
