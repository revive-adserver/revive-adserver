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

use Admin_DA;
use DataGenerator;
use Date;
use OA_Dal;
use OA_Dll_Advertiser;
use OA_Dll_AdvertiserInfo;
use OA_Dll_Banner;
use OA_Dll_BannerInfo;
use OA_Dll_Campaign;
use OA_Dll_CampaignInfo;
use OA_Permission_User;
use PHPUnit\Framework\Attributes\Group;

require_once MAX_PATH . '/lib/OA/Dll/Advertiser.php';
require_once MAX_PATH . '/lib/OA/Dll/AdvertiserInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Campaign.php';
require_once MAX_PATH . '/lib/OA/Dll/CampaignInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Banner.php';
require_once MAX_PATH . '/lib/OA/Dll/BannerInfo.php';
/**
 * A class for testing DLL Banner methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class BannerTest extends DllTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown bannerId Error';
    public $unknownFormatError = 'Unrecognized image file format';
    public $fileSizeTooBigError = 'Image file size is greater than 16 bytes';

    public $binaryGif;

    protected function setUp(): void
    {
        $this->binaryGif = "GIF89a\001\0\001\0\200\0\0\377\377\377\0\0\0!\371\004\0\0\0\0\0,\0\0\0\0\001\0\001\0\0\002\002D\001\0;";

        $this->agencyId = DataGenerator::generateOne('agency');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testIsStorageTypeAllowed(): void
    {
        $allowedBanners = $GLOBALS['_MAX']['CONF']['allowedBanners'];
        $types = ['web' => 'web', 'sql' => 'sql', 'url' => 'url', 'html' => 'html', 'txt' => 'text'];

        try {
            foreach ($types as $storageType => $configKey) {
                $GLOBALS['_MAX']['CONF']['allowedBanners'] = array_fill_keys(array_values($types), false);

                $this->assertFalse((bool) OA_Dll_Banner::isStorageTypeAllowed($storageType));
                $this->assertTrue((bool) OA_Dll_Banner::isStorageTypeAllowed($storageType, $storageType));

                $otherType = $storageType === 'web' ? 'sql' : 'web';
                $this->assertFalse((bool) OA_Dll_Banner::isStorageTypeAllowed($storageType, $otherType));

                $GLOBALS['_MAX']['CONF']['allowedBanners'][$configKey] = true;
                $this->assertEquals([$storageType], OA_Dll_Banner::getAllowedStorageTypes());
                $this->assertTrue((bool) OA_Dll_Banner::isStorageTypeAllowed($storageType));
                $this->assertTrue((bool) OA_Dll_Banner::isStorageTypeAllowed($storageType, $otherType));
            }

            foreach (['', 'unknown', null, [], ['sql']] as $invalidType) {
                $this->assertFalse((bool) OA_Dll_Banner::isStorageTypeAllowed($invalidType));
            }
        } finally {
            $GLOBALS['_MAX']['CONF']['allowedBanners'] = $allowedBanners;
        }
    }

    public function testStorageTypeRestrictions(): void
    {
        $allowedBanners = $GLOBALS['_MAX']['CONF']['allowedBanners'];
        $dllBanner = new OA_Dll_Banner();
        $banner = new OA_Dll_BannerInfo();
        $banner->campaignId = DataGenerator::generateOne('campaigns', true);
        $banner->storageType = 'url';

        try {
            $GLOBALS['_MAX']['CONF']['allowedBanners']['url'] = false;
            $this->assertFalse((bool) $dllBanner->_validate($banner));

            $GLOBALS['_MAX']['CONF']['allowedBanners']['url'] = true;
            $this->assertTrue((bool) $dllBanner->_validate($banner));

            $doBanner = OA_Dal::factoryDO('banners');
            $doBanner->campaignid = $banner->campaignId;
            $doBanner->storagetype = 'url';
            $banner->bannerId = DataGenerator::generateOne($doBanner);

            // Existing banners keep their type even if it is disabled or another type is submitted.
            $GLOBALS['_MAX']['CONF']['allowedBanners']['url'] = false;
            $banner->storageType = 'sql';
            $this->assertTrue((bool) $dllBanner->_validate($banner));
            $this->assertEquals('url', $banner->storageType);
        } finally {
            $GLOBALS['_MAX']['CONF']['allowedBanners'] = $allowedBanners;
        }
    }

    /**
     * A method to test Add, Modify and Delete.
     */
    public function testAddModifyDelete(): void
    {
        $GLOBALS['_MAX']['CONF']['store']['mode'] = 0;
        $GLOBALS['_MAX']['CONF']['store']['webDir'] = MAX_PATH . '/var';

        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);
        $dllBannerPartialMock = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllCampaignPartialMock->expects($this->once())->method('checkPermissions')->willReturn(true);

        $dllBannerPartialMock->expects($this->exactly(12))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $oBannerInfo = new OA_Dll_BannerInfo();
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo),
            (string) $dllBannerPartialMock->getLastError(),
        );

        // Modify
        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo),
            (string) $dllBannerPartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllBannerPartialMock->delete($oBannerInfo->bannerId),
            (string) $dllBannerPartialMock->getLastError(),
        );


        // Add gif (SQL stored)
        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->campaignId = $oCampaignInfo->campaignId;
        $oBannerInfo2->storageType = 'sql';
        $oBannerInfo2->aImage = [
            'filename' => '1x1.gif',
            'content' => $this->binaryGif,
        ];

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo2),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $doBanners = OA_Dal::staticGetDO('banners', $oBannerInfo2->bannerId);
        $this->assertEquals(1, $doBanners->width);
        $this->assertEquals(1, $doBanners->height);
        $this->assertEquals('gif', $doBanners->contenttype);

        $doImages = OA_Dal::staticGetDO('images', $doBanners->filename);
        $this->assertEquals($doImages->contents, $this->binaryGif);

        // Add gif (Web stored)
        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->campaignId = $oCampaignInfo->campaignId;
        $oBannerInfo2->storageType = 'web';
        $oBannerInfo2->aImage = [
            'filename' => '1x1.gif',
            'content' => $this->binaryGif,
        ];

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo2),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $doBanners = OA_Dal::staticGetDO('banners', $oBannerInfo2->bannerId);
        $this->assertEquals(1, $doBanners->width);
        $this->assertEquals(1, $doBanners->height);
        $this->assertEquals('gif', $doBanners->contenttype);

        $img = $GLOBALS['_MAX']['CONF']['store']['webDir'] . '/' . $doBanners->filename;
        $this->assertEquals(file_get_contents($img), $this->binaryGif);

        $this->assertTrue(unlink($img));

        // Modify to different gif
        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->bannerId = (int) $doBanners->bannerid;
        $oBannerInfo2->aImage = [
            'filename' => 'foo.gif',
            'content' => $this->binaryGif,
        ];

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo2),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $doBanners = OA_Dal::staticGetDO('banners', $oBannerInfo2->bannerId);
        $this->assertEquals(1, $doBanners->width);
        $this->assertEquals(1, $doBanners->height);
        $this->assertEquals('gif', $doBanners->contenttype);

        $img = $GLOBALS['_MAX']['CONF']['store']['webDir'] . '/' . $doBanners->filename;
        $this->assertEquals(file_get_contents($img), $this->binaryGif);
        $this->assertTrue(unlink($img));

        // Add mangled banner
        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->campaignId = $oCampaignInfo->campaignId;
        $oBannerInfo2->storageType = 'sql';
        $oBannerInfo2->aImage = [
            'filename' => 'test.gif',
            'content' => 'foobar',
        ];

        $this->assertTrue(
            (!$dllBannerPartialMock->modify($oBannerInfo2) &&
                          $dllBannerPartialMock->getLastError() == $this->unknownFormatError),
            $this->_getMethodShouldReturnError($this->unknownFormatError),
        );

        // Add banner bigger than allowed file size
        $GLOBALS['_MAX']['CONF']['store']['maxFilesize'] = 16;

        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->campaignId = $oCampaignInfo->campaignId;
        $oBannerInfo2->storageType = 'sql';
        $oBannerInfo2->aImage = [
            'filename' => 'bigger.gif',
            'content' => $this->binaryGif,
        ];

        $this->assertTrue(
            (!$dllBannerPartialMock->modify($oBannerInfo2) &&
                $dllBannerPartialMock->getLastError() == $this->fileSizeTooBigError),
            $this->_getMethodShouldReturnError($this->fileSizeTooBigError),
        );

        // Reset max file size
        $GLOBALS['_MAX']['CONF']['store']['maxFilesize'] = 0;

        // Modify not existing id
        $this->assertTrue(
            (!$dllBannerPartialMock->modify($oBannerInfo) &&
                          $dllBannerPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllBannerPartialMock->delete($oBannerInfo->bannerId) &&
                           $dllBannerPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Changing the size of a banner updates its links, as the user interface does
     */
    public function testModifySizeUpdatesLinks(): void
    {
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $campaignId = DataGenerator::generateOne($doCampaigns, true);
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->storagetype = 'html';
        $doBanners->width = 468;
        $doBanners->height = 60;
        $bannerId = DataGenerator::generateOne($doBanners);
        Admin_DA::addAdZone(['zone_id' => 0, 'ad_id' => $bannerId]);

        $agencyId = OA_Dal::staticGetDO('clients', OA_Dal::staticGetDO('campaigns', $campaignId)->clientid)->agencyid;
        $aZoneIds = [];
        foreach (['468x60' => [468, 60], '120x600' => [120, 600], 'any' => [-1, -1], 'unlinked' => [120, 600]] as $name => [$width, $height]) {
            $doAffiliates = OA_Dal::factoryDO('affiliates');
            $doAffiliates->agencyid = $agencyId;
            $doZones = OA_Dal::factoryDO('zones');
            $doZones->affiliateid = DataGenerator::generateOne($doAffiliates);
            $doZones->width = $width;
            $doZones->height = $height;
            $aZoneIds[$name] = DataGenerator::generateOne($doZones);
            if ('unlinked' !== $name) {
                Admin_DA::addPlacementZone(['zone_id' => $aZoneIds[$name], 'placement_id' => $campaignId]);
                MAX_addLinkedAdsToZone($aZoneIds[$name], $campaignId);
            }
        }
        $aLinked = static fn (): array => array_keys(array_intersect(
            ['direct' => 0] + $aZoneIds,
            array_keys(Admin_DA::getAdZones(['ad_id' => $bannerId], false, 'zone_id')),
        ));
        $this->assertSame(['direct', '468x60', 'any'], $aLinked());

        $dllBanner = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);
        $dllBanner->method('checkPermissions')->willReturn(true);

        $oBanner = new OA_Dll_BannerInfo();
        $oBanner->bannerId = (int) $bannerId;
        $oBanner->bannerName = 'renamed';
        $this->assertTrue((bool) $dllBanner->modify($oBanner), (string) $dllBanner->getLastError());
        $this->assertSame(['direct', '468x60', 'any'], $aLinked());

        $oBanner->width = 120;
        $oBanner->height = 600;
        $this->assertTrue((bool) $dllBanner->modify($oBanner), (string) $dllBanner->getLastError());
        $this->assertSame(['direct', '120x600', 'any'], $aLinked());
    }

    public function testGetLinkedBannersByZone(): void
    {
        $zoneId = DataGenerator::generateOne('zones', true);
        $otherZoneId = DataGenerator::generateOne('zones', true);
        $bannerId = DataGenerator::generateOne('banners', true);
        $otherBannerId = DataGenerator::generateOne('banners', true);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->zone_id = $zoneId;
        $doAdZone->ad_id = $bannerId;
        DataGenerator::generateOne($doAdZone);

        $doAdZone = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZone->zone_id = $otherZoneId;
        $doAdZone->ad_id = $otherBannerId;
        DataGenerator::generateOne($doAdZone);

        $dllBanner = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);
        $dllBanner->expects($this->once())->method('checkPermissions')->willReturn(true);

        $aBannerList = null;
        $this->assertTrue((bool) $dllBanner->getLinkedBannersByZone($zoneId, $aBannerList));
        $this->assertEquals(1, count($aBannerList));
        $this->assertEquals($aBannerList[0]->bannerId, $bannerId);
        $this->assertNotEquals($aBannerList[0]->bannerId, $otherBannerId);

        $aBannerList = null;
        $invalidIdDllBanner = new OA_Dll_Banner();
        $this->assertFalse((bool) $invalidIdDllBanner->getLinkedBannersByZone(-1, $aBannerList));
        $this->assertEquals([], $aBannerList);
        $this->assertEquals('Unknown zoneId Error', (string) $invalidIdDllBanner->getLastError());
    }

    /**
     * A method to test Modify, moving the banner to a new campaign.
     */
    public function testAddModifyNoCampaignPermissions(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);
        $dllBannerPartialMock = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->method('checkPermissions')->willReturn(true);
        $dllCampaignPartialMock->method('checkPermissions')->willReturn(true);

        // Fail the first and last check
        $dllBannerPartialMock->method('checkPermissions')->willReturnOnConsecutiveCalls(false, true, true, true, true, false);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $oBannerInfo = new OA_Dll_BannerInfo();
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        // Add, failing
        $this->assertFalse((bool) $dllBannerPartialMock->modify($oBannerInfo));

        // Add, success
        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $dllCampaignPartialMock->modify($oCampaignInfo);

        // Move banner
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $dllCampaignPartialMock->modify($oCampaignInfo);

        // Move banner w/ failing permissions check
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertFalse((bool) $dllBannerPartialMock->modify($oBannerInfo));
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);
        $dllBannerPartialMock = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllCampaignPartialMock->expects($this->once())->method('checkPermissions')->willReturn(true);

        $dllBannerPartialMock->expects($this->exactly(6))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );


        // Add
        $oBannerInfo1 = new OA_Dll_BannerInfo();
        $oBannerInfo1->bannerName = 'test name 1';
        $oBannerInfo1->storageType = 'url';
        $oBannerInfo1->imageURL = 'image url';
        $oBannerInfo1->htmlTemplate = 'html Template';
        $oBannerInfo1->width = 2;
        $oBannerInfo1->height = 3;
        $oBannerInfo1->url = 'url';
        $oBannerInfo1->campaignId = $oCampaignInfo->campaignId;

        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->bannerName = 'test name 2';
        $oBannerInfo2->campaignId = $oCampaignInfo->campaignId;
        // Add
        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo1),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo2),
            (string) $dllBannerPartialMock->getLastError(),
        );

        $oBannerInfo1Get = null;
        $oBannerInfo2Get = null;
        // Get
        $this->assertTrue(
            (bool) $dllBannerPartialMock->getBanner(
                $oBannerInfo1->bannerId,
                $oBannerInfo1Get,
            ),
            (string) $dllBannerPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllBannerPartialMock->getBanner(
                $oBannerInfo2->bannerId,
                $oBannerInfo2Get,
            ),
            (string) $dllBannerPartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'bannerName');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'storageType');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'imageURL');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'htmlTemplate');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'width');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'height');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'url');
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'campaignId');
        $this->assertFieldEqual($oBannerInfo2, $oBannerInfo2Get, 'bannerName');

        // Get List
        $aBannerList = [];
        $this->assertTrue(
            (bool) $dllBannerPartialMock->getBannerListByCampaignId(
                $oCampaignInfo->campaignId,
                $aBannerList,
            ),
            (string) $dllBannerPartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aBannerList) == 2,
        );
        $oBannerInfo1Get = $aBannerList[0];
        $oBannerInfo2Get = $aBannerList[1];
        if ($oBannerInfo1->bannerId == $oBannerInfo2Get->bannerId) {
            $oBannerInfo1Get = $aBannerList[1];
            $oBannerInfo2Get = $aBannerList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oBannerInfo1, $oBannerInfo1Get, 'bannerName');
        $this->assertFieldEqual($oBannerInfo2, $oBannerInfo2Get, 'bannerName');


        // Delete
        $this->assertTrue(
            (bool) $dllBannerPartialMock->delete($oBannerInfo1->bannerId),
            (string) $dllBannerPartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllBannerPartialMock->getBanner(
                $oBannerInfo1->bannerId,
                $oBannerInfo1Get,
            ) &&
                          $dllBannerPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Method to run all tests for banner statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);
        $dllBannerPartialMock = $this->createPartialMock(OA_Dll_Banner::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllCampaignPartialMock->expects($this->once())->method('checkPermissions')->willReturn(true);

        $dllBannerPartialMock->expects($this->exactly(5))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $oBannerInfo = new OA_Dll_BannerInfo();
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertTrue(
            (bool) $dllBannerPartialMock->modify($oBannerInfo),
            (string) $dllBannerPartialMock->getLastError(),
        );

        // Get no data
        $rsBannerStatistics = null;
        $this->assertTrue((bool) $dllBannerPartialMock->$methodName(
            $oBannerInfo->bannerId,
            new Date('2001-12-01'),
            new Date('2007-09-19'),
            false,
            $rsBannerStatistics,
        ), (string) $dllBannerPartialMock->getLastError());

        $this->assertTrue(isset($rsBannerStatistics));
        if (is_array($rsBannerStatistics)) {
            $this->assertEquals(0, count($rsBannerStatistics), 'No records should be returned');
        } else {
            $this->assertEquals(0, $rsBannerStatistics->getRowCount(), 'No records should be returned');
        }

        // Test for wrong date order
        $rsBannerStatistics = null;
        $this->assertTrue(
            (!$dllBannerPartialMock->$methodName(
                $oBannerInfo->bannerId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsBannerStatistics,
            ) &&
            $dllBannerPartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllBannerPartialMock->delete($oBannerInfo->bannerId),
            (string) $dllBannerPartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsBannerStatistics = null;
        $this->assertTrue(
            (!$dllBannerPartialMock->$methodName(
                $oBannerInfo->bannerId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsBannerStatistics,
            ) &&
            $dllBannerPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test getBannerDailyStatistics.
     */
    public function testDailyStatistics(): void
    {
        $this->_testStatistics('getBannerDailyStatistics');
    }

    /**
     * A method to test getBannerHourlyStatistics.
     */
    public function testHourlyStatistics(): void
    {
        $this->_testStatistics('getBannerHourlyStatistics');
    }

    /**
     * A method to test getBannerPublisherStatistics.
     */
    public function testPublisherStatistics(): void
    {
        $this->_testStatistics('getBannerPublisherStatistics');
    }

    /**
     * A method to test getBannerZoneStatistics.
     */
    public function testZoneStatistics(): void
    {
        $this->_testStatistics('getBannerZoneStatistics');
    }

    /**
     * Advertiser users need the activate/deactivate permissions to change
     * the status of a banner, on top of the edit one.
     */
    public function testModifyStatusAdvertiserPermissions(): void
    {
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->status = OA_ENTITY_STATUS_RUNNING;
        $doBanners->acls_updated = '2007-04-05 16:18:00';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $doClients = OA_Dal::staticGetDO('clients', DataGenerator::getReferenceId('clients'));

        $dllBanner = new OA_Dll_Banner();

        try {
            $userId = $this->_loginAs($doClients->account_id, [
                OA_PERM_BANNER_EDIT => 1,
                OA_PERM_BANNER_ACTIVATE => 0,
                OA_PERM_BANNER_DEACTIVATE => 0,
            ]);

            // Other changes are allowed, as long as the status stays the same
            $oBannerInfo = new OA_Dll_BannerInfo();
            $oBannerInfo->bannerId = $bannerId;
            $oBannerInfo->bannerName = 'renamed';
            $oBannerInfo->status = OA_ENTITY_STATUS_RUNNING;
            $this->assertTrue((bool) $dllBanner->modify($oBannerInfo), (string) $dllBanner->getLastError());

            // Deactivate, denied
            $oBannerInfo = new OA_Dll_BannerInfo();
            $oBannerInfo->bannerId = $bannerId;
            $oBannerInfo->status = OA_ENTITY_STATUS_PAUSED;
            $this->assertFalse((bool) $dllBanner->modify($oBannerInfo));
            $this->assertEquals(OA_ENTITY_STATUS_RUNNING, OA_Dal::staticGetDO('banners', $bannerId)->status);

            // Deactivate, allowed
            $this->_setPermission($doClients->account_id, $userId, OA_PERM_BANNER_DEACTIVATE, 1);
            $this->assertTrue((bool) $dllBanner->modify($oBannerInfo), (string) $dllBanner->getLastError());
            $this->assertEquals(OA_ENTITY_STATUS_PAUSED, OA_Dal::staticGetDO('banners', $bannerId)->status);

            // Activate, denied
            $oBannerInfo->status = OA_ENTITY_STATUS_RUNNING;
            $this->assertFalse((bool) $dllBanner->modify($oBannerInfo));
            $this->assertEquals(OA_ENTITY_STATUS_PAUSED, OA_Dal::staticGetDO('banners', $bannerId)->status);

            // Activate, allowed
            $this->_setPermission($doClients->account_id, $userId, OA_PERM_BANNER_ACTIVATE, 1);
            $this->assertTrue((bool) $dllBanner->modify($oBannerInfo), (string) $dllBanner->getLastError());
            $this->assertEquals(OA_ENTITY_STATUS_RUNNING, OA_Dal::staticGetDO('banners', $bannerId)->status);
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
