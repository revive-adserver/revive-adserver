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

namespace RV\Tests\Integration\OA\Cache;

use PHPUnit\Framework\Attributes\Group;
use OA_Cache_DeliveryCacheCommon;
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Cache/DeliveryCacheCommon.php';
/**
 * A class for testing the OA_Cache_DeliveryCacheCommon class.
 *
 * @package    OpenXCache
 * @subpackage TestSuite
 */
#[Group('mol')]
class DeliveryCacheCommonTest extends DeliveryCacheTestCase
{
    /**
     * An instance of OA_Cache_DeliveryCacheCommon
     *
     * @var OA_Cache_DeliveryCacheCommon
     */
    public $oDeliveryCacheCommon;

    protected function setUp(): void
    {
        $this->oDeliveryCacheCommon = new OA_Cache_DeliveryCacheCommon();

        // Make sure that delivery cache is clear for tests
        $this->oDeliveryCacheCommon->invalidateAll();
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
        $this->oDeliveryCacheCommon?->invalidateAll();
    }

    /**
     * Method tests invalidateAll method
     *
     */
    public function test_invalidateAll(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $filename = 'testname' . $i;
            OA_Delivery_Cache_store($filename, $i);
        }
        for ($i = 0; $i < 5; $i++) {
            $this->assertEquals($i, OA_Delivery_Cache_fetch('testname' . $i));
        }
        $result = $this->oDeliveryCacheCommon->invalidateAll();
        $this->assertTrue((bool) $result);

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse((bool) OA_Delivery_Cache_fetch('testname' . $i));
        }
    }

    /**
     * Method tests invalidateGetAdCache method
     */
    public function test_invalidateGetAdCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetAd($aIds['banners'][0]);
        // Change something in banner
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->get($aIds['banners'][0]);
        $doBanners->description = 'new description';
        $doBanners->update();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetAd($aIds['banners'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetAdCache($aIds['banners'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetAd($aIds['banners'][0]), $cachedData);
    }

    /**
     * Method tests invalidateGetAccountTZsCache method
     */
    public function test_invalidateGetAccountTZsCache(): void
    {
        $cachedData = MAX_cacheGetAccountTZs();

        // Add Admin user and set time zone in his preferences
        $doAccount = OA_Dal::factoryDO('accounts');
        $doAccount->account_type = 'ADMIN';
        $accountId = DataGenerator::generateOne($doAccount);

        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'timezone';
        $doPreferences->account_type = 'ADMIN';
        $preferencesId = DataGenerator::generateOne($doPreferences);

        $doAccountPreferenceAssoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccountPreferenceAssoc->account_id = $accountId;
        $doAccountPreferenceAssoc->preference_id = $preferencesId;
        $doAccountPreferenceAssoc->value = 'new value';
        DataGenerator::generateOne($doAccountPreferenceAssoc);

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetAccountTZs(), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetAccountTZsCache();
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetAccountTZs(), $cachedData);
    }

    /**
     * Method tests invalidateZoneLinkedAdsCache method
     */
    public function test_invalidateZoneLinkedAdsCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetZoneLinkedAds($aIds['zones'][0]);
        // Change zone
        $doZone = OA_Dal::factoryDO('zones');
        $doZone->get($aIds['zones'][0]);
        $doZone->zonename = 'new name';
        $doZone->update();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($aIds['zones'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateZoneLinkedAdsCache($aIds['zones'][0]);
        // Now expect changes in cache
        $cachedData2 = MAX_cacheGetZoneLinkedAds($aIds['zones'][0]);
        $this->assertNotEquals($cachedData2, $cachedData);

        // Change linked banner
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->get($aIds['banners'][0]);
        $doBanners->description = 'new description';
        $doBanners->update();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($aIds['zones'][0]), $cachedData2);
        $this->oDeliveryCacheCommon->invalidateZoneLinkedAdsCache($aIds['zones'][0]);
        // Now expect changes in cache
        $cachedData3 = MAX_cacheGetZoneLinkedAds($aIds['zones'][0]);
        $this->assertNotEquals($cachedData3, $cachedData2);

        // Unlink banner
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->zone_id = $aIds['zones'][0];
        $doAdZoneAssoc->ad_id = $aIds['banners'][0];
        $doAdZoneAssoc->delete();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($aIds['zones'][0]), $cachedData3);
        $this->oDeliveryCacheCommon->invalidateZoneLinkedAdsCache($aIds['zones'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetZoneLinkedAds($aIds['zones'][0]), $cachedData3);
    }


    /**
     * Method tests invalidateGetZoneInfoCache method
     */
    public function test_invalidateGetZoneInfoCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetZoneInfo($aIds['zones'][0]);
        // Change zone
        $doZone = OA_Dal::factoryDO('zones');
        $doZone->get($aIds['zones'][0]);
        $doZone->zonename = 'new name';
        $doZone->update();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetZoneInfo($aIds['zones'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetZoneInfoCache($aIds['zones'][0]);
        // Now expect changes in cache
        $cachedData2 = MAX_cacheGetZoneInfo($aIds['zones'][0]);
        $this->assertNotEquals($cachedData2, $cachedData);
    }

    /**
     * Method tests invalidateGetCreativeCache method
     */
    public function test_invalidateGetCreativeCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetCreative($aIds['images'][0]);
        // Change something in image
        $doImage = OA_Dal::factoryDO('images');
        $doImage->get($aIds['images'][0]);
        $doImage->contents = 'new content';
        $doImage->update();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetCreative($aIds['images'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetCreativeCache($aIds['images'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetCreative($aIds['images'][0]), $cachedData);
    }

    /**
     * Method tests invalidateGetTrackerCache method
     */
    public function test_invalidateGetTrackerCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetTracker($aIds['trackers'][0]);
        // Do some changes in tracker
        $doTracker = OA_Dal::factoryDO('trackers');
        $doTracker->get($aIds['trackers'][0]);
        $doTracker->description = 'new description';
        $doTracker->update();
        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetTracker($aIds['trackers'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetTrackerCache($aIds['trackers'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetTracker($aIds['trackers'][0]), $cachedData);
    }

    /**
     * Method tests invalidateGetTrackerVariablesCache method
     */
    public function test_invalidateGetTrackerVariablesCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetTrackerVariables($aIds['trackers'][0]);
        // Add new variable to the tracker
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->trackerid = $aIds['trackers'][0];
        DataGenerator::generateOne($doVariables);

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetTrackerVariables($aIds['trackers'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetTrackerVariablesCache($aIds['trackers'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetTrackerVariables($aIds['trackers'][0]), $cachedData);
    }

    /**
     * Method tests invalidateCheckIfMaintenanceShouldRunCache method
     */
    public function test_invalidateCheckIfMaintenanceShouldRunCache(): void
    {
        $interval = $GLOBALS['_MAX']['CONF']['maintenance']['operationInterval'] * 60;

        // Set value for maintenace_timestamp that maintenace should run now
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'maintenance_timestamp';
        $doAppVar->value = MAX_commonGetTimeNow() - 2 * $interval;
        $doAppVar->insert();

        $cachedData = MAX_cacheCheckIfMaintenanceShouldRun();

        // Set value for maintenace_timestamp that maintenace shouldn't be run
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'maintenance_timestamp';
        $doAppVar->value = MAX_commonGetTimeNow() + $interval;
        $doAppVar->update();

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheCheckIfMaintenanceShouldRun(), $cachedData);
        $this->oDeliveryCacheCommon->invalidateCheckIfMaintenanceShouldRunCache();
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheCheckIfMaintenanceShouldRun(), $cachedData);
    }

    /**
     * Method tests invalidateGetChannelLimitationsCache method
     */
    public function test_invalidateGetChannelLimitationsCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = MAX_cacheGetChannelLimitations($aIds['channel'][0]);

        // Change channel data
        $doChannel = OA_Dal::factoryDO('channel');
        $doChannel->get($aIds['channel'][0]);
        $doChannel->acl_plugins = 'new value';
        $doChannel->update();

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetChannelLimitations($aIds['channel'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidateGetChannelLimitationsCache($aIds['channel'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetChannelLimitations($aIds['channel'][0]), $cachedData);
    }

    /**
     * Method tests invalidatePublisherZonesCache method
     */
    public function test_invalidatePublisherZonesCache(): void
    {
        $aIds = $this->_createTestData();
        $this->_createTestCacheFiles($aIds);

        $cachedData = OA_cacheGetPublisherZones($aIds['affiliates'][0]);
        // Change zone
        $doZone = OA_Dal::factoryDO('zones');
        $doZone->get($aIds['zones'][0]);
        $doZone->zonename = 'new name';
        $doZone->update();
        // Expect no changes in cache
        $this->assertEquals(OA_cacheGetPublisherZones($aIds['affiliates'][0]), $cachedData);
        $this->oDeliveryCacheCommon->invalidatePublisherZonesCache($aIds['zones'][0]);
        // Now expect changes in cache
        $cachedData2 = OA_cacheGetPublisherZones($aIds['affiliates'][0]);
        $this->assertNotEquals($cachedData2, $cachedData);

        // Delete zone
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->zoneid = $aIds['zones'][0];
        $doZones->delete();
        // Expect no changes in cache
        $this->assertEquals(OA_cacheGetPublisherZones($aIds['affiliates'][0]), $cachedData2);
        $this->oDeliveryCacheCommon->invalidatePublisherZonesCache($aIds['affiliates'][0]);
        // Now expect changes in cache
        $cachedData3 = OA_cacheGetPublisherZones($aIds['affiliates'][0]);
        $this->assertNotEquals($cachedData3, $cachedData2);
    }
}
