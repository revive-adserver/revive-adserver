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

namespace RV\Tests\Integration\OA\Dll;

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use OA_Dll_Zone;
use DataGenerator;
use OA_Dll_Publisher;
use OA_Dll_ZoneInfo;
use OA_Dll_PublisherInfo;
use OA_Dal;
use Date;
use TestEnv;
use OX_Component;
use OA_Permission;
use OA_Permission_User;
use Admin_DA;

require_once MAX_PATH . '/lib/OA/Dll/Publisher.php';
require_once MAX_PATH . '/lib/OA/Dll/PublisherInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Zone.php';
require_once MAX_PATH . '/lib/OA/Dll/ZoneInfo.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Campaigns.php';
Language_Loader::load();
/**
 * A class for testing DLL Zone methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class ZoneTest extends DllTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown zoneId Error';
    public $chainError = 'Cannot chain a zone to itself';

    public function testValidateZoneTypeError(): void
    {
        $zone = new OA_Dll_Zone();
        $zone->clearErrors();
        foreach ([0, 3, 4, null] as $type) {
            $this->assertTrue((bool) $zone->_validateZoneType($type));
            $this->assertEquals('', (string) $zone->getLastError());
        }

        // Interstitials (1) and pop-ups (2) were removed in 7.0
        foreach ([1, 2, 99] as $type) {
            $zone->clearErrors();
            $this->assertFalse((bool) $zone->_validateZoneType($type));
            $this->assertEquals('Zone type is wrong!', (string) $zone->getLastError());
        }
    }

    protected function setUp(): void
    {
        $this->agencyId = DataGenerator::generateOne('agency');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * A method to test Add, Modify and Delete.
     */
    public function testAddModifyDelete(): void
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllPublisherPartialMock->method('checkPermissions')->willReturn(true);

        $dllZonePartialMock->expects($this->exactly(14))->method('checkPermissions')->willReturn(true);

        $oZoneInfo = new OA_Dll_ZoneInfo();
        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        $oZoneInfo->zoneName = 'test zone';
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        // Add
        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Modify
        $oZoneInfo->zoneName = 'modified zone';

        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Chain zone to itself
        $oZoneInfo->chainedZoneId = $oZoneInfo->zoneId;
        $this->assertTrue(
            (!$dllZonePartialMock->modify($oZoneInfo) &&
                $dllZonePartialMock->getLastError() == $this->chainError),
            $this->_getMethodShouldReturnError($this->chainError),
        );

        // Chain zone to non existing zone
        $oZoneInfo->chainedZoneId = 100000;
        $this->assertTrue(
            (!$dllZonePartialMock->modify($oZoneInfo) &&
                $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllZonePartialMock->delete($oZoneInfo->zoneId),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllZonePartialMock->modify($oZoneInfo) &&
                $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllZonePartialMock->delete($oZoneInfo->zoneId) &&
                $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    public function testGetLinkedZonesByBannerId(): void
    {
        $bannerId = DataGenerator::generateOne('banners', true);
        $otherBannerId = DataGenerator::generateOne('banners', true);
        $zoneId = DataGenerator::generateOne('zones', true);
        $otherZoneId = DataGenerator::generateOne('zones', true);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $bannerId;
        $doAdZone->zone_id = $zoneId;
        DataGenerator::generateOne($doAdZone);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->ad_id = $otherBannerId;
        $doAdZone->zone_id = $otherZoneId;
        DataGenerator::generateOne($doAdZone);

        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->expects($this->once())->method('checkPermissions')->willReturn(true);

        $aZoneList = null;
        $this->assertTrue((bool) $dllZone->getLinkedZonesByBannerId($bannerId, $aZoneList));
        $this->assertEquals(1, count($aZoneList));
        $this->assertEquals($aZoneList[0]->zoneId, $zoneId);
        $this->assertNotEquals($aZoneList[0]->zoneId, $otherZoneId);

        $aZoneList = null;
        $invalidIdDllZone = new OA_Dll_Zone();
        $this->assertFalse((bool) $invalidIdDllZone->getLinkedZonesByBannerId(-1, $aZoneList));
        $this->assertEquals([], $aZoneList);
        $this->assertEquals('Unknown bannerId Error', (string) $invalidIdDllZone->getLastError());
    }

    /**
     * A method to test Modify, moving the zone to a new publisher.
     */
    public function testAddModifyNoPublisherPermissions(): void
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllPublisherPartialMock->method('checkPermissions')->willReturn(true);


        // Fail the first and last check
        $dllZonePartialMock->expects($this->exactly(6))->method('checkPermissions')->willReturnOnConsecutiveCalls(false, true, true, true, true, false);

        $oZoneInfo = new OA_Dll_ZoneInfo();
        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        $oZoneInfo->zoneName = 'test zone';
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        // Add, failing
        $this->assertFalse((bool) $dllZonePartialMock->modify($oZoneInfo));

        // Add, success
        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo),
            (string) $dllZonePartialMock->getLastError(),
        );

        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher 2";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        // Move zone
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo),
            (string) $dllZonePartialMock->getLastError(),
        );

        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher 3";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);

        // Move zone w/ failing permissions check
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        $this->assertFalse((bool) $dllZonePartialMock->modify($oZoneInfo));
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllPublisherPartialMock->method('checkPermissions')->willReturn(true);

        $dllZonePartialMock->expects($this->exactly(7))->method('checkPermissions')->willReturn(true);

        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;
        $dllPublisherPartialMock->modify($oPublisherInfo);

        $oZoneInfo1 = new OA_Dll_ZoneInfo();
        $oZoneInfo1->publisherId = $oPublisherInfo->publisherId;
        $oZoneInfo1->zoneName = 'test name 1';
        $oZoneInfo1->type = 3;
        $oZoneInfo1->width = 4;
        $oZoneInfo1->height = 5;

        $oZoneInfo2 = new OA_Dll_ZoneInfo();
        $oZoneInfo2->publisherId = $oPublisherInfo->publisherId;
        $oZoneInfo2->zoneName = 'test name 2';

        // Add zone 1
        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo1),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Chain zone 2 to 1
        $oZoneInfo2->chainedZoneId = $oZoneInfo1->zoneId;

        // Add zone 2
        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo2),
            (string) $dllZonePartialMock->getLastError(),
        );

        $oZoneInfo1Get = null;
        $oZoneInfo2Get = null;

        // Get
        $this->assertTrue(
            (bool) $dllZonePartialMock->getZone(
                $oZoneInfo1->zoneId,
                $oZoneInfo1Get,
            ),
            (string) $dllZonePartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllZonePartialMock->getZone(
                $oZoneInfo2->zoneId,
                $oZoneInfo2Get,
            ),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'zoneName');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'publisherId');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'type');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'width');
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'height');
        $this->assertFieldEqual($oZoneInfo2, $oZoneInfo2Get, 'zoneName');
        $this->assertFieldEqual($oZoneInfo2, $oZoneInfo2Get, 'chainedZoneId');

        // Get List
        $aZoneList = [];
        $this->assertTrue(
            (bool) $dllZonePartialMock->getZoneListByPublisherId(
                $oPublisherInfo->publisherId,
                $aZoneList,
            ),
            (string) $dllZonePartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aZoneList) == 2,
        );
        $oZoneInfo1Get = $aZoneList[0];
        $oZoneInfo2Get = $aZoneList[1];
        if ($oZoneInfo1->zoneId == $oZoneInfo2Get->zoneId) {
            $oZoneInfo1Get = $aZoneList[1];
            $oZoneInfo2Get = $aZoneList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oZoneInfo1, $oZoneInfo1Get, 'zoneName');
        $this->assertFieldEqual($oZoneInfo2, $oZoneInfo2Get, 'zoneName');


        // Delete
        $this->assertTrue(
            (bool) $dllZonePartialMock->delete($oZoneInfo1->zoneId),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllZonePartialMock->getZone(
                $oZoneInfo1->zoneId,
                $oZoneInfo1Get,
            ) &&
                          $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Method to run all tests for zone statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllPublisherPartialMock->method('checkPermissions')->willReturn(true);

        $dllZonePartialMock->expects($this->exactly(5))->method('checkPermissions')->willReturn(true);

        $oZoneInfo = new OA_Dll_ZoneInfo();
        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = "Publisher";
        $oPublisherInfo->agencyId = $this->agencyId;

        $dllPublisherPartialMock->modify($oPublisherInfo);
        $oZoneInfo->publisherId = $oPublisherInfo->publisherId;

        // Add
        $this->assertTrue(
            (bool) $dllZonePartialMock->modify($oZoneInfo),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Get no data
        $rsZoneStatistics = null;
        $this->assertTrue(
            (bool) $dllZonePartialMock->$methodName(
                $oZoneInfo->zoneId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsZoneStatistics,
            ),
            (string) $dllZonePartialMock->getLastError(),
        );

        $this->assertTrue(isset($rsZoneStatistics));
        if (is_array($rsZoneStatistics)) {
            $this->assertEquals(0, count($rsZoneStatistics), 'No records should be returned');
        } else {
            $this->assertEquals(0, $rsZoneStatistics->getRowCount(), 'No records should be returned');
        }

        // Test for wrong date order
        $rsZoneStatistics = null;
        $this->assertTrue(
            (!$dllZonePartialMock->$methodName(
                $oZoneInfo->zoneId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsZoneStatistics,
            ) &&
            $dllZonePartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllZonePartialMock->delete($oZoneInfo->zoneId),
            (string) $dllZonePartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsZoneStatistics = null;
        $this->assertTrue(
            (!$dllZonePartialMock->$methodName(
                $oZoneInfo->zoneId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsZoneStatistics,
            ) &&
            $dllZonePartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test getZoneDailyStatistics.
     */
    public function testDailyStatistics(): void
    {
        $this->_testStatistics('getZoneDailyStatistics');
    }

    /**
     * A method to test getZoneHourlyStatistics.
     */
    public function testHourlyStatistics(): void
    {
        $this->_testStatistics('getZoneHourlyStatistics');
    }

    /**
     * A method to test getZoneAdvertiserStatistics.
     */
    public function testAdvertiserStatistics(): void
    {
        $this->_testStatistics('getZoneAdvertiserStatistics');
    }

    /**
     * A method to test getZoneCampaignStatistics.
     */
    public function testCampaignStatistics(): void
    {
        $this->_testStatistics('getZoneCampaignStatistics');
    }

    /**
     * A method to test getZoneBannerStatistics.
     */
    public function testBannerStatistics(): void
    {
        $this->_testStatistics('getZoneBannerStatistics');
    }

    public function testLinkUnlinkBanner(): void
    {
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllZonePartialMock->expects($this->exactly(5))->method('checkPermissions')->willReturn(true);

        // Non existent zone
        $this->assertFalse((bool) $dllZonePartialMock->linkBanner(1, 1));

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->width = '468';
        $doZones->height = '60';
        $zoneId = DataGenerator::generateOne($doZones);

        // Non existent banner
        $this->assertFalse((bool) $dllZonePartialMock->linkBanner($zoneId, 1));

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->width = '468';
        $doBanners->height = '60';
        $bannerId = DataGenerator::generateOne($doBanners);

        // Matching banner
        $this->assertTrue((bool) $dllZonePartialMock->linkBanner($zoneId, $bannerId));

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->width = '234';
        $doBanners->height = '60';
        $bannerId2 = DataGenerator::generateOne($doBanners);

        // Non matching banner
        $this->assertFalse((bool) $dllZonePartialMock->linkBanner($zoneId, $bannerId2));

        // Matching banner
        $this->assertTrue((bool) $dllZonePartialMock->unlinkBanner($zoneId, $bannerId));

        // Non matching banner
        $this->assertFalse((bool) $dllZonePartialMock->unlinkBanner($zoneId, $bannerId2));
    }

    /**
     * Changing the size or type of a zone updates its links, as the user interface does
     */
    public function testModifyUpdatesLinks(): void
    {
        $dllZone = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);
        $dllZone->method('checkPermissions')->willReturn(true);

        [$zoneId] = $this->_createZone($this->agencyId);
        $campaignId = $this->_createCampaignWithBanner($this->agencyId);
        $aBannerIds = ['468x60' => OA_Dal::staticGetDO('banners', 'campaignid', $campaignId)->bannerid];
        $aBanners = ['120x600' => ['web', 120, 600], 'nosize' => ['html', -1, -1], 'text' => ['txt', 0, 0]];
        foreach ($aBanners as $name => [$storageType, $width, $height]) {
            $doBanners = OA_Dal::factoryDO('banners');
            $doBanners->campaignid = $campaignId;
            $doBanners->storagetype = $storageType;
            $doBanners->width = $width;
            $doBanners->height = $height;
            $aBannerIds[$name] = DataGenerator::generateOne($doBanners);
        }

        // Linked on its own, without its campaign
        $directId = OA_Dal::staticGetDO('banners', 'campaignid', $this->_createCampaignWithBanner($this->agencyId))->bannerid;
        $aBannerIds['direct 468x60'] = $directId;

        // Another zone, which must not change
        [$otherZoneId] = $this->_createZone($this->agencyId);
        foreach ([$zoneId, $otherZoneId] as $id) {
            $this->assertTrue((bool) $dllZone->linkCampaign($id, $campaignId));
            $this->assertTrue((bool) $dllZone->linkBanner($id, $directId));
        }

        $aLinked = static function (int $zoneId) use ($aBannerIds): array {
            $aNames = array_keys(array_intersect($aBannerIds, array_keys(Admin_DA::getAdZones(['zone_id' => $zoneId], false, 'ad_id'))));
            sort($aNames);
            return $aNames;
        };
        $modify = function (array $aFields) use ($dllZone, $zoneId): void {
            $oZone = new OA_Dll_ZoneInfo();
            $oZone->zoneId = (int) $zoneId;
            foreach ($aFields as $field => $value) {
                $oZone->$field = $value;
            }
            $this->assertTrue((bool) $dllZone->modify($oZone), (string) $dllZone->getLastError());
        };

        $aOriginal = ['468x60', 'direct 468x60', 'nosize'];
        $this->assertSame($aOriginal, $aLinked($zoneId));

        // The size stays the same
        $modify(['zoneName' => 'renamed']);
        $this->assertSame($aOriginal, $aLinked($zoneId));

        $modify(['width' => 120, 'height' => 600]);
        $this->assertSame(['120x600', 'nosize'], $aLinked($zoneId));

        // Any size
        $modify(['width' => -1, 'height' => -1]);
        $this->assertSame(['120x600', '468x60', 'nosize'], $aLinked($zoneId));

        // Only the type changes
        $modify(['type' => phpAds_ZoneText]);
        $this->assertSame(['text'], $aLinked($zoneId));

        // Email zones start from scratch
        $modify(['type' => MAX_ZoneEmail]);
        $this->assertSame([], $aLinked($zoneId));
        $this->assertSame([], Admin_DA::getPlacementZones(['zone_id' => $zoneId]));

        $this->assertSame($aOriginal, $aLinked($otherZoneId));
    }

    public function testLinkUnlinkCampaign(): void
    {
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllZonePartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        // Non existent zone
        $this->assertFalse((bool) $dllZonePartialMock->linkCampaign(1, 1));

        [$zoneId] = $this->_createZone($this->agencyId);

        // Non existent campaign
        $this->assertFalse((bool) $dllZonePartialMock->linkCampaign($zoneId, 1));

        $campaignId = $this->_createCampaignWithBanner($this->agencyId);

        $this->assertTrue((bool) $dllZonePartialMock->linkCampaign($zoneId, $campaignId));

        $this->assertTrue((bool) $dllZonePartialMock->unlinkCampaign($zoneId, $campaignId));
    }

    public function testLinkCampaignAsWebsiteUser(): void
    {
        [$zoneId, $accountId] = $this->_createZone($this->agencyId);
        $campaignId = $this->_createCampaignWithBanner($this->agencyId);
        $otherCampaignId = $this->_createCampaignWithBanner(DataGenerator::generateOne('agency'));

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'website-user';
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);
        OA_Permission::setAccountAccess($accountId, $userId);
        OA_Permission::storeUserAccountsPermissions([OA_PERM_ZONE_LINK], $accountId, $userId);

        $oUser = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        // Without an admin account in the test database, any linked user would be seen as admin
        $oUser->aUser['is_admin'] = false;
        $oUser->loadAccountData($accountId);
        $previousUser = $GLOBALS['session']['user'] ?? null;
        $GLOBALS['session']['user'] = $oUser;

        $dllZone = new OA_Dll_Zone();

        // Campaign of the same agency
        $this->assertTrue((bool) $dllZone->linkCampaign($zoneId, $campaignId));
        $this->assertEquals(count(Admin_DA::getPlacementZones(['zone_id' => $zoneId])), 1);
        $this->assertEquals(count(Admin_DA::getAdZones(['zone_id' => $zoneId])), 1);

        // Campaign of another agency
        $this->assertFalse((bool) $dllZone->linkCampaign($zoneId, $otherCampaignId));
        $this->assertEquals($dllZone->getLastError(), 'Access forbidden');
        $this->assertEquals(count(Admin_DA::getPlacementZones(['zone_id' => $zoneId])), 1);

        $GLOBALS['session']['user'] = $previousUser;
    }

    /**
     * @return array The zone ID and the account ID of its website
     */
    private function _createZone($agencyId)
    {
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $agencyId;
        $affiliateId = DataGenerator::generateOne($doAffiliates);

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $affiliateId;
        $doZones->width = '468';
        $doZones->height = '60';

        return [DataGenerator::generateOne($doZones), OA_Dal::staticGetDO('affiliates', $affiliateId)->account_id];
    }

    private function _createCampaignWithBanner($agencyId)
    {
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = DataGenerator::generateOne($doClients);
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->width = '468';
        $doBanners->height = '60';
        DataGenerator::generateOne($doBanners);

        return $campaignId;
    }

    public function testGenerateTags(): void
    {
        TestEnv::installPluginPackage('openXInvocationTags');
        $dllZonePartialMock = $this->createPartialMock(OA_Dll_Zone::class, ['checkPermissions']);

        $dllZonePartialMock->expects($this->exactly(6))->method('checkPermissions')->willReturn(true);

        // Non existent zone
        $this->assertFalse((bool) $dllZonePartialMock->generateTags(1, 'foo'));

        $doZones = OA_Dal::factoryDO('zones');
        $doZones->width = '468';
        $doZones->height = '60';
        $zoneId = DataGenerator::generateOne($doZones);

        // Non existent code type
        $this->assertFalse((bool) $dllZonePartialMock->generateTags($zoneId, 'foo'));

        // The pop-up and interstitial tags were removed in 7.0
        $this->assertFalse((bool) $dllZonePartialMock->generateTags($zoneId, 'popup'));
        $this->assertFalse((bool) $dllZonePartialMock->generateTags($zoneId, 'adlayer'));

        // Not allowed code type
        $isAllowedAdjsTags = $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'];
        $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'] = false;
        $this->assertFalse((bool) $dllZonePartialMock->generateTags($zoneId, 'adjs'));

        // Allowed code type
        $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'] = true;
        $tag1 = $dllZonePartialMock->generateTags($zoneId, 'adjs');
        $tag2 = $dllZonePartialMock->generateTags($zoneId, 'adjs', ['source' => 'x']);

        $this->assertTrue((bool) $tag1);
        $this->assertTrue((bool) $tag2);
        $this->assertNotEquals($tag1, $tag2);
        $GLOBALS['_MAX']['CONF']['oxInvocationTags']['isAllowedAdjs'] = $isAllowedAdjsTags;
        TestEnv::uninstallPluginPackage('openXInvocationTags');
    }

    public function testGetAllowedTags(): void
    {
        TestEnv::installPluginPackage('openXInvocationTags');
        $dllZone = new OA_Dll_Zone();
        $aZoneAllowedTags = $dllZone->getAllowedTags();
        // Test if only and all allowed tags are returned
        $count = 0;
        $invocationTags = OX_Component::getComponents('invocationTags');
        foreach ($invocationTags as $pluginKey => $invocationTag) {
            if ($invocationTag->isAllowed(null, null)) {
                $count++;
                $this->assertTrue(in_array($pluginKey, $aZoneAllowedTags));
            } else {
                $this->assertFalse(in_array($pluginKey, $aZoneAllowedTags));
            }
        }
        $this->assertEquals($count, count($aZoneAllowedTags));
        // tests if spc is disallowed anyway
        $GLOBALS['_MAX']['CONF']['spc']['allowed'] = true;
        $aZoneAllowedTags = $dllZone->getAllowedTags();
        $this->assertFalse(in_array('spc', $aZoneAllowedTags));
        unset($GLOBALS['_MAX']['CONF']['spc']['allowed']);
        TestEnv::uninstallPluginPackage('openXInvocationTags');
    }

    /**
     * Trafficker users need the zone delete permission to delete a zone.
     */
    public function testDeleteTraffickerPermissions(): void
    {
        $zoneId = DataGenerator::generateOne('zones', true);
        $doAffiliates = OA_Dal::staticGetDO('affiliates', DataGenerator::getReferenceId('affiliates'));

        $dllZone = new OA_Dll_Zone();

        try {
            $userId = $this->_loginAs($doAffiliates->account_id, [
                OA_PERM_ZONE_DELETE => 0,
            ]);

            // Denied
            $this->assertFalse((bool) $dllZone->delete($zoneId));
            $this->assertTrue((bool) OA_Dal::staticGetDO('zones', $zoneId));

            // Allowed
            $this->_setPermission($doAffiliates->account_id, $userId, OA_PERM_ZONE_DELETE, 1);
            $this->assertTrue((bool) $dllZone->delete($zoneId), (string) $dllZone->getLastError());
            $this->assertFalse(OA_Dal::staticGetDO('zones', $zoneId));
        } finally {
            unset($GLOBALS['session']['user']);
        }
    }

    private function _loginAs($accountId, array $aPermissions)
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'dll-test-' . $accountId;
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        $doAccountUserAssoc = OA_Dal::factoryDO('account_user_assoc');
        $doAccountUserAssoc->account_id = $accountId;
        $doAccountUserAssoc->user_id = $userId;
        $doAccountUserAssoc->insert();

        foreach ($aPermissions as $permissionId => $isAllowed) {
            $this->_setPermission($accountId, $userId, $permissionId, $isAllowed);
        }

        $oUser = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        // Without an admin account in the test database, any linked user would be seen as admin
        $oUser->aUser['is_admin'] = false;
        $GLOBALS['session']['user'] = $oUser;

        return $userId;
    }

    private function _setPermission($accountId, $userId, $permissionId, $isAllowed)
    {
        $doAupa = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAupa->account_id = $accountId;
        $doAupa->user_id = $userId;
        $doAupa->permission_id = $permissionId;
        $doAupa->delete();

        $doAupa = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAupa->account_id = $accountId;
        $doAupa->user_id = $userId;
        $doAupa->permission_id = $permissionId;
        $doAupa->is_allowed = $isAllowed;
        $doAupa->insert();
    }
}
