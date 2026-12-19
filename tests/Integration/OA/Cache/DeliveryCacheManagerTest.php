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
use OA_Cache_DeliveryCacheManager;
use DataGenerator;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Cache/DeliveryCacheManager.php';
/**
 * A class for testing the OA_Cache_DeliveryCacheManager class.
 *
 * @package    OpenXCache
 * @subpackage TestSuite
 *
 */
#[Group('mol')]
class DeliveryCacheManagerTest extends DeliveryCacheTestCase
{
    /**
     * Array of database object Ids
     * @see DeliveryCacheTestCase::_createTestData()
     *
     * @var array
     */
    public $_aIds;

    /**
     * An instance of OA_Cache_DeliveryCacheManager
     *
     * @var OA_Cache_DeliveryCacheManager
     */
    public $oDeliveryCacheManager;

    protected function setUp(): void
    {
        $this->oDeliveryCacheManager = new OA_Cache_DeliveryCacheManager();

        // Make sure that delivery cache is clear for tests
        $this->oDeliveryCacheManager->invalidateAll();
        // Prepare sample data
        $this->_aIds = $this->_createTestData();
        $this->_createTestCacheFiles($this->_aIds);
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
        $this->oDeliveryCacheManager?->invalidateAll();
    }

    /**
     * Method tests invalidateBannerCache method
     */
    public function test_invalidateBannerCache(): void
    {
        $cachedData = MAX_cacheGetAd($this->_aIds['banners'][0]);
        $zoneLinkingCachedData = MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]);

        // Change something in banner
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->get($this->_aIds['banners'][0]);
        $doBanners->description = 'new description';
        $doBanners->update();

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetAd($this->_aIds['banners'][0]), $cachedData);
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]), $zoneLinkingCachedData);

        $this->oDeliveryCacheManager->invalidateBannerCache($this->_aIds['banners'][0]);

        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetAd($this->_aIds['banners'][0]), $cachedData);
        $this->assertNotEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]), $zoneLinkingCachedData);
    }

    /**
     * Method tests invalidateImageCache method
     */
    public function test_invalidateImageCache(): void
    {
        $cachedData = MAX_cacheGetCreative($this->_aIds['images'][0]);

        // Change something in image
        $doImage = OA_Dal::factoryDO('images');
        $doImage->get($this->_aIds['images'][0]);
        $doImage->contents = 'new contents';
        $doImage->update();

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetCreative($this->_aIds['images'][0]), $cachedData);

        $this->oDeliveryCacheManager->invalidateImageCache($this->_aIds['images'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetCreative($this->_aIds['images'][0]), $cachedData);
    }

    /**
     * Method tests invalidateZoneCache method
     *
     */
    public function test_invalidateZoneCache(): void
    {
        $cachedZoneInfoData = MAX_cacheGetZoneInfo($this->_aIds['zones'][0]);
        $cachedZoneLinkedAdsData = MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]);
        $cachedPublisherZonesData = OA_cacheGetPublisherZones($this->_aIds['affiliates'][0]);

        // Change zonename
        $doZone = OA_Dal::factoryDO('zones');
        $doZone->get($this->_aIds['zones'][0]);
        $doZone->zonename = 'new name';
        $doZone->update();

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetZoneInfo($this->_aIds['zones'][0]), $cachedZoneInfoData);
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]), $cachedZoneLinkedAdsData);
        $this->assertEquals(OA_cacheGetPublisherZones($this->_aIds['affiliates'][0]), $cachedPublisherZonesData);

        $this->oDeliveryCacheManager->invalidateZoneCache($this->_aIds['zones'][0]);

        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetZoneInfo($this->_aIds['zones'][0]), $cachedZoneInfoData);
        $this->assertNotEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]), $cachedZoneLinkedAdsData);
        $this->assertNotEquals(OA_cacheGetPublisherZones($this->_aIds['affiliates'][0]), $cachedPublisherZonesData);
    }

    /**
     * Method tests invalidateWebsiteCache method
     */
    public function test_invalidateWebsiteCache(): void
    {
        $cachedData = OA_cacheGetPublisherZones($this->_aIds['zones'][0]);

        // Delete zone
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->zoneid = $this->_aIds['zones'][0];
        $doZones->delete();

        // Expect no changes in cache
        $this->assertEquals(OA_cacheGetPublisherZones($this->_aIds['zones'][0]), $cachedData);

        $this->oDeliveryCacheManager->invalidateWebsiteCache($this->_aIds['zones'][0]);

        // Now expect changes in cache
        $this->assertNotEquals(OA_cacheGetPublisherZones($this->_aIds['zones'][0]), $cachedData);
    }

    /**
     * Method tests invalidateZonesLinkingCache method
     */
    public function test_invalidateZonesLinkingCache(): void
    {
        $cachedData[0] = MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]);
        $cachedData[1] = MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][1]);

        $aZonesIds = [$this->_aIds['zones'][0], $this->_aIds['zones'][1]];

        // Unlink zones from campaign
        $dalZones = OA_Dal::factoryDAL('zones');
        $dalZones->unlinkZonesFromCampaign($aZonesIds, $this->_aIds['campaigns'][0]);

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]), $cachedData[0]);
        $this->assertEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][1]), $cachedData[1]);

        $this->oDeliveryCacheManager->invalidateZonesLinkingCache($aZonesIds);

        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][0]), $cachedData[0]);
        $this->assertNotEquals(MAX_cacheGetZoneLinkedAds($this->_aIds['zones'][1]), $cachedData[1]);
    }

    /**
     * Method tests invalidateTrackerCache method
     */
    public function test_invalidateTrackerCache(): void
    {
        $cachedTrackerData = MAX_cacheGetTracker($this->_aIds['trackers'][0]);
        $cachedTrackerVariablesData = MAX_cacheGetTrackerVariables($this->_aIds['trackers'][0]);

        // Do some changes in tracker
        $doTracker = OA_Dal::factoryDO('trackers');
        $doTracker->get($this->_aIds['trackers'][0]);
        $doTracker->description = 'new description';
        $doTracker->update();

        // Add new variable to the tracker
        $doVariables = OA_Dal::factoryDO('variables');
        $doVariables->trackerid = $this->_aIds['trackers'][0];
        DataGenerator::generateOne($doVariables);

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetTracker($this->_aIds['trackers'][0]), $cachedTrackerData);
        $this->assertEquals(MAX_cacheGetTrackerVariables($this->_aIds['trackers'][0]), $cachedTrackerVariablesData);

        $this->oDeliveryCacheManager->invalidateTrackerCache($this->_aIds['trackers'][0]);

        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetTracker($this->_aIds['trackers'][0]), $cachedTrackerData);
        $this->assertNotEquals(MAX_cacheGetTrackerVariables($this->_aIds['trackers'][0]), $cachedTrackerVariablesData);
    }

    /**
     * Method tests invalidateChannelCache method
     */
    public function test_invalidateChannelCache(): void
    {
        $cachedData = MAX_cacheGetChannelLimitations($this->_aIds['channel'][0]);

        // Change channel data
        $doChannel = OA_Dal::factoryDO('channel');
        $doChannel->get($this->_aIds['channel'][0]);
        $doChannel->acl_plugins = 'new value';
        $doChannel->update();

        // Expect no changes in cache
        $this->assertEquals(MAX_cacheGetChannelLimitations($this->_aIds['channel'][0]), $cachedData);
        $this->oDeliveryCacheManager->invalidateChannelCache($this->_aIds['channel'][0]);
        // Now expect changes in cache
        $this->assertNotEquals(MAX_cacheGetChannelLimitations($this->_aIds['channel'][0]), $cachedData);
    }

    /**
     * Method tests invalidateSystemSettingsCache method
     */
    public function test_invalidateSystemSettingsCache(): void
    {
        $interval = $GLOBALS['_MAX']['CONF']['maintenance']['operationInterval'] * 60;

        // store orginal settings
        $currentClick = $GLOBALS['_MAX']['CONF']['file']['click'];
        // Set maintenace timestamp to 48h ago
        $doAppVar = OA_Dal::factoryDO('application_variable');
        $doAppVar->name = 'maintenance_timestamp';
        $doAppVar->value = MAX_commonGetTimeNow() - 2 * $interval;
        $doAppVar->insert();

        // Remember current cache
        $cachedTZData = MAX_cacheGetAccountTZs();
        $cachedMaintenanceData = MAX_cacheCheckIfMaintenanceShouldRun();

        // Change JS settings, Time Zone, and time of Last Run of maintenace
        $GLOBALS['_MAX']['CONF']['file']['click'] = 'click.php';

        $doAppVar->name = 'maintenance_timestamp';
        $doAppVar->value = MAX_commonGetTimeNow() + $interval;
        $doAppVar->update();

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

        // Expect no changes in cache files
        $this->assertEquals(MAX_cacheGetAccountTZs(), $cachedTZData);
        $this->assertEquals(MAX_cacheCheckIfMaintenanceShouldRun(), $cachedMaintenanceData);

        $this->oDeliveryCacheManager->invalidateSystemSettingsCache();

        // Now expect changes in cache files
        $this->assertNotEquals(MAX_cacheGetAccountTZs(), $cachedTZData);
        $this->assertNotEquals(MAX_cacheCheckIfMaintenanceShouldRun(), $cachedMaintenanceData);

        // restore orginal settings
        $GLOBALS['_MAX']['CONF']['file']['click'] = $currentClick;
    }
}
