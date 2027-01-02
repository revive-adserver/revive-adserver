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

use DataGenerator;
use Date;
use OA_Dal;
use OA_Dal_Maintenance_Priority;
use OA_DB;
use OA_ServiceLocator;
use OX_OperationInterval;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use TestEnv;

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dal/Maintenance/Priority.php';
/**
 * A class for testing the updatePriorities() method of the
 * non-DB specific OA_Dal_Maintenance_Priority class.
 *
 * @package    OpenXDal
 * @subpackage TestSuite
 */
#[Group('dal')]
class Priority_updatePrioritiesTest extends TestCase
{
    public $aIds = [];

    /**
     * Method to test the updatePriorities method.
     *
     * Test 1: Test with no Date registered in the service locator, ensure false returned.
     * Test 2: Test with no data in the database, ensure data is correctly stored.
     * Test 3: Test with previous test data in the database, ensure data is correctly stored.
     * Test 4: Test with an obscene number of items, and ensure that the packet size is
     *         not exceeded (no asserts, test suite will simply fail if unable to work).
     */
    public function testUpdatePriorities(): void
    {
        /**
         * @TODO Locate where clean up doesn't happen before this test, and fix!
         */
        TestEnv::restoreEnv();

        $conf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();

        // Insert the data into the ad_zone_assoc table, as an ad is linked to a zone
        $this->_generateTestData();

        // Test 1
        $oServiceLocator = OA_ServiceLocator::instance();
        $oServiceLocator->remove('now');
        $aData =
            [
                [
                    'ads' => [
                        [
                            'ad_id' => $this->aIds['ad'],
                            'zone_id' => $this->aIds['zone'],
                            'required_impressions' => '1000',
                            'requested_impressions' => '1000',
                            'priority' => '0.45',
                            'priority_factor' => null,
                            'priority_factor_limited' => false,
                            'past_zone_traffic_fraction' => null,
                        ],
                    ],
                ],
            ];
        $result = $oMaxDalMaintenance->updatePriorities($aData);
        $this->assertFalse((bool) $result);

        // Test 2
        $oDate = new Date();
        $oServiceLocator->register('now', $oDate);
        $result = $oMaxDalMaintenance->updatePriorities($aData);
        $this->assertTrue((bool) $result);
        $query = "
            SELECT
                ad_id,
                zone_id,
                priority
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['ad_zone_assoc'], true) . "
            WHERE
                ad_id = {$this->aIds['ad']} AND zone_id = {$this->aIds['zone']}";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals($this->aIds['ad'], $aRow['ad_id']);
        $this->assertEquals($this->aIds['zone'], $aRow['zone_id']);
        $this->assertEquals(0.45, $aRow['priority']);
        $query = "
            SELECT
                operation_interval,
                operation_interval_id,
                interval_start,
                interval_end,
                ad_id,
                zone_id,
                required_impressions,
                requested_impressions,
                priority,
                priority_factor,
                priority_factor_limited,
                past_zone_traffic_fraction,
                created,
                created_by,
                expired,
                expired_by
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['data_summary_ad_zone_assoc'], true) . "
            WHERE
                ad_id = {$this->aIds['ad']}";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $currentOperationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID($oDate);
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($oDate);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals($currentOperationIntervalID, $aRow['operation_interval_id']);
        $this->assertEquals($aDates['start']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_start']);
        $this->assertEquals($aDates['end']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_end']);
        $this->assertEquals($this->aIds['ad'], $aRow['ad_id']);
        $this->assertEquals($this->aIds['zone'], $aRow['zone_id']);
        $this->assertEquals(1000, $aRow['required_impressions']);
        $this->assertEquals(1000, $aRow['requested_impressions']);
        $this->assertEquals(0.45, $aRow['priority']);
        $this->assertNull($aRow['priority_factor']);
        $this->assertFalse((bool) $aRow['priority_factor_limited']);
        $this->assertNull($aRow['past_zone_traffic_fraction']);
        $this->assertEquals($oDate->format('%Y-%m-%d %H:%M:%S'), $aRow['created']);
        $this->assertEquals(0, $aRow['created_by']);
        $this->assertNull($aRow['expired']);
        $this->assertNull($aRow['expired_by']);

        // Test 3
        $aData =
            [
                [
                    'ads' => [
                        [
                            'ad_id' => $this->aIds['ad'],
                            'zone_id' => $this->aIds['zone'],
                            'required_impressions' => 2000,
                            'requested_impressions' => 2000,
                            'priority' => 0.9,
                            'priority_factor' => 0.1,
                            'priority_factor_limited' => false,
                            'past_zone_traffic_fraction' => 0.99,
                        ],
                        [
                            'ad_id' => $this->aIds['ad'] + 1,
                            'zone_id' => $this->aIds['ad'] + 1,
                            'required_impressions' => 500,
                            'requested_impressions' => 500,
                            'priority' => 0.1,
                            'priority_factor' => 0.2,
                            'priority_factor_limited' => true,
                            'past_zone_traffic_fraction' => 0.45,
                        ],
                    ],
                ],
            ];
        $oOldDate = new Date();
        $oOldDate->copy($oDate);
        $oDate = new Date();
        $oServiceLocator->register('now', $oDate);
        $result = $oMaxDalMaintenance->updatePriorities($aData);
        $this->assertTrue((bool) $result);
        $query = "
            SELECT
                ad_id,
                zone_id,
                priority
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['ad_zone_assoc'], true) . "
            WHERE
                ad_id = {$this->aIds['ad']} AND zone_id = {$this->aIds['zone']}";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $this->assertEquals($this->aIds['ad'], $aRow['ad_id']);
        $this->assertEquals($this->aIds['zone'], $aRow['zone_id']);
        $this->assertEquals(0.9, $aRow['priority']);
        $query = "
            SELECT
                operation_interval,
                operation_interval_id,
                interval_start,
                interval_end,
                ad_id,
                zone_id,
                required_impressions,
                requested_impressions,
                priority,
                priority_factor,
                priority_factor_limited,
                past_zone_traffic_fraction,
                created,
                created_by,
                expired,
                expired_by
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['data_summary_ad_zone_assoc'], true) . "
            WHERE
                ad_id = {$this->aIds['ad']}
                AND expired IS NOT NULL";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $currentOperationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID($oOldDate);
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($oOldDate);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals($currentOperationIntervalID, $aRow['operation_interval_id']);
        $this->assertEquals($aDates['start']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_start']);
        $this->assertEquals($aDates['end']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_end']);
        $this->assertEquals($this->aIds['ad'], $aRow['ad_id']);
        $this->assertEquals($this->aIds['ad'], $aRow['zone_id']);
        $this->assertEquals(1000, $aRow['required_impressions']);
        $this->assertEquals(1000, $aRow['requested_impressions']);
        $this->assertEquals(0.45, $aRow['priority']);
        $this->assertNull($aRow['priority_factor']);
        $this->assertFalse((bool) $aRow['priority_factor_limited']);
        $this->assertNull($aRow['past_zone_traffic_fraction']);
        $this->assertEquals($oOldDate->format('%Y-%m-%d %H:%M:%S'), $aRow['created']);
        $this->assertEquals(0, $aRow['created_by']);
        $this->assertEquals($oDate->format('%Y-%m-%d %H:%M:%S'), $aRow['expired']);
        $this->assertEquals(0, $aRow['expired_by']);
        $query = "
            SELECT
                operation_interval,
                operation_interval_id,
                interval_start,
                interval_end,
                ad_id,
                zone_id,
                required_impressions,
                requested_impressions,
                priority,
                priority_factor,
                priority_factor_limited,
                past_zone_traffic_fraction,
                created,
                created_by,
                expired,
                expired_by
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['data_summary_ad_zone_assoc'], true) . "
            WHERE
                ad_id = {$this->aIds['ad']}
                AND expired IS NULL";
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $currentOperationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID($oDate);
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($oDate);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals($currentOperationIntervalID, $aRow['operation_interval_id']);
        $this->assertEquals($aDates['start']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_start']);
        $this->assertEquals($aDates['end']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_end']);
        $this->assertEquals($this->aIds['ad'], $aRow['ad_id']);
        $this->assertEquals($this->aIds['ad'], $aRow['zone_id']);
        $this->assertEquals(2000, $aRow['required_impressions']);
        $this->assertEquals(2000, $aRow['requested_impressions']);
        $this->assertEquals(0.9, $aRow['priority']);
        $this->assertEquals(0.1, $aRow['priority_factor']);
        $this->assertFalse((bool) $aRow['priority_factor_limited']);
        $this->assertEquals(0.99, $aRow['past_zone_traffic_fraction']);
        $this->assertEquals($oDate->format('%Y-%m-%d %H:%M:%S'), $aRow['created']);
        $this->assertEquals(0, $aRow['created_by']);
        $this->assertNull($aRow['expired']);
        $this->assertNull($aRow['expired_by']);
        $query = "
            SELECT
                operation_interval,
                operation_interval_id,
                interval_start,
                interval_end,
                ad_id,
                zone_id,
                required_impressions,
                requested_impressions,
                priority,
                priority_factor,
                priority_factor_limited,
                past_zone_traffic_fraction,
                created,
                created_by,
                expired,
                expired_by
            FROM
                " . $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['data_summary_ad_zone_assoc'], true) . "
            WHERE
                ad_id = " . ($this->aIds['ad'] + 1);
        $rc = $oDbh->query($query);
        $aRow = $rc->fetchRow();
        $currentOperationIntervalID = OX_OperationInterval::convertDateToOperationIntervalID($oDate);
        $aDates = OX_OperationInterval::convertDateToOperationIntervalStartAndEndDates($oDate);
        $this->assertEquals($conf['maintenance']['operationInterval'], $aRow['operation_interval']);
        $this->assertEquals($currentOperationIntervalID, $aRow['operation_interval_id']);
        $this->assertEquals($aDates['start']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_start']);
        $this->assertEquals($aDates['end']->format('%Y-%m-%d %H:%M:%S'), $aRow['interval_end']);
        $this->assertEquals($this->aIds['ad'] + 1, $aRow['ad_id']);
        $this->assertEquals($this->aIds['ad'] + 1, $aRow['zone_id']);
        $this->assertEquals(500, $aRow['required_impressions']);
        $this->assertEquals(500, $aRow['requested_impressions']);
        $this->assertEquals(0.1, $aRow['priority']);
        $this->assertEquals(0.2, $aRow['priority_factor']);
        $this->assertTrue((bool) $aRow['priority_factor_limited']);
        $this->assertEquals(0.45, $aRow['past_zone_traffic_fraction']);
        $this->assertEquals($oDate->format('%Y-%m-%d %H:%M:%S'), $aRow['created']);
        $this->assertEquals(0, $aRow['created_by']);
        $this->assertNull($aRow['expired']);
        $this->assertNull($aRow['expired_by']);

        // Test 4
        $aData = [];
        for ($i = 1; $i < 5000; $i++) {
            $aData[$i] =
                [
                    'ads' => [
                        [
                            'ad_id' => $i,
                            'zone_id' => $i,
                            'required_impressions' => 2000,
                            'requested_impressions' => 2000,
                            'priority' => 0.9,
                            'priority_factor' => 0.1,
                            'priority_factor_limited' => false,
                            'past_zone_traffic_fraction' => 0.99,
                        ],
                    ],
                ];
        }
        $oOldDate = new Date();
        $oOldDate->copy($oDate);
        $oDate = new Date();
        $oServiceLocator->register('now', $oDate);
        $result = $oMaxDalMaintenance->updatePriorities($aData);
        TestEnv::restoreEnv('dropTmpTables');
    }

    /**
     * Method to test that updatePriorities() resets the priorities without a new value,
     * without running queries for the ones that are already zero, or that have a new value.
     */
    public function testUpdatePrioritiesZeroing(): void
    {
        TestEnv::restoreEnv();

        $conf = $GLOBALS['_MAX']['CONF'];
        $oDbh = OA_DB::singleton();
        $table = $oDbh->quoteIdentifier($conf['table']['prefix'] . $conf['table']['ad_zone_assoc'], true);

        $this->_generateTestData();

        // The link that gets a new priority already has one, and must not be reset first
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->get($this->aIds['ad_zone']);
        $doAdZone->priority = 0.2;
        $doAdZone->update();

        // Link the ad to other zones: one with an old priority, the others already at zero
        $staleZoneId = $this->aIds['zone'] + 1;
        foreach ([0.5, 0, 0, 0] as $i => $priority) {
            $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
            $doAdZone->ad_id = $this->aIds['ad'];
            $doAdZone->zone_id = $staleZoneId + $i;
            $doAdZone->priority = $priority;
            $doAdZone->link_type = MAX_AD_ZONE_LINK_NORMAL;
            DataGenerator::generateOne($doAdZone);
        }

        $aData = [
            $this->aIds['zone'] => [
                'ads' => [
                    $this->aIds['ad'] => [
                        'ad_id' => $this->aIds['ad'],
                        'zone_id' => $this->aIds['zone'],
                        'required_impressions' => 1000,
                        'requested_impressions' => 1000,
                        'priority' => 0.45,
                        'priority_factor' => null,
                        'priority_factor_limited' => false,
                        'past_zone_traffic_fraction' => null,
                    ],
                ],
            ],
        ];

        OA_ServiceLocator::instance()->register('now', new Date());
        $oMaxDalMaintenance = new OA_Dal_Maintenance_Priority();

        // Only MyISAM tables have their priorities reset one by one
        $isMyISAM = in_array(strtolower($conf['database']['type']), ['mysql', 'mysqli']) && strcasecmp($conf['table']['type'], 'myisam') === 0;
        $countUpdates = fn () => (int) $oDbh->queryRow("SHOW SESSION STATUS LIKE 'Com_update'")['value'];

        $updates = $isMyISAM ? $countUpdates() : 0;
        $this->assertTrue($oMaxDalMaintenance->updatePriorities($aData));
        if ($isMyISAM) {
            // The old priority, the new priority, and the expiry of the previous ones
            $this->assertSame(3, $countUpdates() - $updates);
        }

        $aPriorities = $oDbh->queryCol("SELECT priority FROM {$table} WHERE link_type = " . MAX_AD_ZONE_LINK_NORMAL . " ORDER BY zone_id");
        $this->assertSame([0.45, 0.0, 0.0, 0.0, 0.0], array_map('floatval', $aPriorities));

        TestEnv::restoreEnv('dropTmpTables');
    }

    /**
     * A private method to generate data for testing.
     *
     * @access private
     */
    public function _generateTestData()
    {
        $oNow = new Date();

        $clientId = DataGenerator::generateOne('clients', true);

        // Populate campaigns table
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->campaignname = 'Test Campaign';
        $doCampaigns->clientid = $clientId;
        $doCampaigns->views = 500;
        $doCampaigns->clicks = 0;
        $doCampaigns->conversions = 401;
        $doCampaigns->status = OA_ENTITY_STATUS_RUNNING;
        $doCampaigns->priority = '4';
        $doCampaigns->weight = 2;
        $doCampaigns->target_impression = 0;
        $doCampaigns->anonymous = 'f';
        $doCampaigns->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $this->aIds['campaign'] = DataGenerator::generateOne($doCampaigns, true);

        // Add a banner
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $this->aIds['campaign'];
        $doBanners->status = OA_ENTITY_STATUS_RUNNING;
        $doBanners->contenttype = 'txt';
        $doBanners->pluginversion = 0;
        $doBanners->storagetype = 'txt';
        $doBanners->filename = '';
        $doBanners->imageurl = '';
        $doBanners->htmltemplate = '';
        $doBanners->htmlcache = '';
        $doBanners->width = 0;
        $doBanners->height = 0;
        $doBanners->weight = 1;
        $doBanners->seq = 0;
        $doBanners->target = '';
        $doBanners->url = 'http://www.example.com';
        $doBanners->alt = 'Test Campaign - Text Banner';
        $doBanners->statustext = '';
        $doBanners->description = '';
        $doBanners->adserver = '';
        $doBanners->block = 0;
        $doBanners->capping = 0;
        $doBanners->session_capping = 0;
        $doBanners->compiledlimitation = 'phpAds_aclCheckDate(\'20050502\', \'!=\') and phpAds_aclCheckClientIP(\'2.22.22.2\', \'!=\') and phpAds_aclCheckLanguage(\'(sq)|(eu)|(fo)|(fi)\', \'!=\')';
        $doBanners->prepend = '';
        $doBanners->append = '';
        $doBanners->bannertype = 0;
        $doBanners->alt_filename = '';
        $doBanners->alt_imageurl = '';
        $doBanners->alt_contenttype = '';
        $doBanners->acls_updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $doBanners->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $this->aIds['ad'] = DataGenerator::generateOne($doBanners);

        // Add an agency record
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = 'Test Agency';
        $doAgency->contact = 'Test Contact';
        $doAgency->email = 'agency@example.com';
        $doAgency->logout_url = 'logout.php';
        $doAgency->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $this->aIds['agency'] = DataGenerator::generateOne($doAgency);

        // Add a client record (advertiser)
        $doClient = OA_Dal::factoryDO('clients');
        $doClient->agencyid = $this->aIds['agency'];
        $doClient->clientname = 'Test Client';
        $doClient->contact = 'yes';
        $doClient->email = 'client@example.com';
        $doClient->report = 't';
        $doClient->reportinterval = 7;
        $doClient->reportlastdate = '2005-03-21';
        $doClient->reportdeactivate = 't';
        $doClient->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $this->aIds['client'] = DataGenerator::generateOne($doClient);

        // Add an affiliate (publisher) record
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $this->aIds['agency'];
        $doAffiliates->name = 'Test Publisher';
        $doAffiliates->mnemonic = 'ABC';
        $doAffiliates->contact = 'Affiliate Contact';
        $doAffiliates->email = 'affiliate@example.com';
        $doAffiliates->website = 'www.example.com';
        $doAffiliates->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $this->aIds['affiliate'] = DataGenerator::generateOne($doAffiliates);

        // Add zone record
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $this->aIds['affiliate'];
        $doZones->zonename = 'Default Zone';
        $doZones->description = '';
        $doZones->delivery = 0;
        $doZones->zonetype = 3;
        $doZones->width = 728;
        $doZones->height = 90;
        $doZones->ad_selection = '';
        $doZones->chain = '';
        $doZones->prepend = '';
        $doZones->append = '';
        $doZones->appendtype = 0;
        $doZones->forceappend = 'f';
        $doZones->updated = $oNow->format('%Y-%m-%d %H:%M:%S');
        $this->aIds['zone'] = DataGenerator::generateOne($doZones);

        // Add ad_zone_assoc record
        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $this->aIds['ad'];
        $doAdZone->zone_id = $this->aIds['zone'];
        $doAdZone->priority = 0;
        $doAdZone->link_type = 1;
        $doAdZone->priority_factor = 1;
        $doAdZone->to_be_delivered = 1;
        $this->aIds['ad_zone'] = DataGenerator::generateOne($doAdZone);
    }
}
