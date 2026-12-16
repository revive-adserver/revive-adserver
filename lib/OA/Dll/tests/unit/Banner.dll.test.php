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

require_once MAX_PATH . '/lib/OA/Dll/Advertiser.php';
require_once MAX_PATH . '/lib/OA/Dll/AdvertiserInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Campaign.php';
require_once MAX_PATH . '/lib/OA/Dll/CampaignInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Banner.php';
require_once MAX_PATH . '/lib/OA/Dll/BannerInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/tests/util/DllUnitTestCase.php';

/**
 * A class for testing DLL Banner methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */


class OA_Dll_BannerTest extends DllUnitTestCase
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

    public function __construct()
    {
        parent::__construct();
        Mock::generatePartial(
            'OA_Dll_Banner',
            'PartialMockOA_Dll_Banner',
            ['checkPermissions'],
        );
        Mock::generatePartial(
            'OA_Dll_Campaign',
            'PartialMockOA_Dll_Campaign_BannerTest',
            ['checkPermissions'],
        );
        Mock::generatePartial(
            'OA_Dll_Advertiser',
            'PartialMockOA_Dll_Advertiser_BannerTest',
            ['checkPermissions', 'getDefaultAgencyId'],
        );

        $this->binaryGif = "GIF89a\001\0\001\0\200\0\0\377\377\377\0\0\0!\371\004\0\0\0\0\0,\0\0\0\0\001\0\001\0\0\002\002D\001\0;";
    }

    public function setUp()
    {
        $this->agencyId = DataGenerator::generateOne('agency');
    }

    public function tearDown()
    {
        DataGenerator::cleanUp();
    }

    public function testIsStorageTypeAllowed()
    {
        $allowedBanners = $GLOBALS['_MAX']['CONF']['allowedBanners'];
        $types = ['web' => 'web', 'sql' => 'sql', 'url' => 'url', 'html' => 'html', 'txt' => 'text'];

        try {
            foreach ($types as $storageType => $configKey) {
                $GLOBALS['_MAX']['CONF']['allowedBanners'] = array_fill_keys(array_values($types), false);

                $this->assertFalse(OA_Dll_Banner::isStorageTypeAllowed($storageType));
                $this->assertTrue(OA_Dll_Banner::isStorageTypeAllowed($storageType, $storageType));

                $otherType = $storageType === 'web' ? 'sql' : 'web';
                $this->assertFalse(OA_Dll_Banner::isStorageTypeAllowed($storageType, $otherType));

                $GLOBALS['_MAX']['CONF']['allowedBanners'][$configKey] = true;
                $this->assertEqual(OA_Dll_Banner::getAllowedStorageTypes(), [$storageType]);
                $this->assertTrue(OA_Dll_Banner::isStorageTypeAllowed($storageType));
                $this->assertTrue(OA_Dll_Banner::isStorageTypeAllowed($storageType, $otherType));
            }

            foreach (['', 'unknown', null, [], ['sql']] as $invalidType) {
                $this->assertFalse(OA_Dll_Banner::isStorageTypeAllowed($invalidType));
            }
        } finally {
            $GLOBALS['_MAX']['CONF']['allowedBanners'] = $allowedBanners;
        }
    }

    public function testStorageTypeRestrictions()
    {
        $allowedBanners = $GLOBALS['_MAX']['CONF']['allowedBanners'];
        $dllBanner = new OA_Dll_Banner();
        $banner = new OA_Dll_BannerInfo();
        $banner->campaignId = DataGenerator::generateOne('campaigns', true);
        $banner->storageType = 'url';

        try {
            $GLOBALS['_MAX']['CONF']['allowedBanners']['url'] = false;
            $this->assertFalse($dllBanner->_validate($banner));

            $GLOBALS['_MAX']['CONF']['allowedBanners']['url'] = true;
            $this->assertTrue($dllBanner->_validate($banner));

            $doBanner = OA_Dal::factoryDO('banners');
            $doBanner->campaignid = $banner->campaignId;
            $doBanner->storagetype = 'url';
            $banner->bannerId = DataGenerator::generateOne($doBanner);

            // Existing banners keep their type even if it is disabled or another type is submitted.
            $GLOBALS['_MAX']['CONF']['allowedBanners']['url'] = false;
            $banner->storageType = 'sql';
            $this->assertTrue($dllBanner->_validate($banner));
            $this->assertEqual($banner->storageType, 'url');
        } finally {
            $GLOBALS['_MAX']['CONF']['allowedBanners'] = $allowedBanners;
        }
    }

    /**
     * A method to test Add, Modify and Delete.
     */
    public function testAddModifyDelete()
    {
        $GLOBALS['_MAX']['CONF']['store']['mode'] = 0;
        $GLOBALS['_MAX']['CONF']['store']['webDir'] = MAX_PATH . '/var';

        $dllAdvertiserPartialMock = new PartialMockOA_Dll_Advertiser_BannerTest($this);
        $dllCampaignPartialMock = new PartialMockOA_Dll_Campaign_BannerTest($this);
        $dllBannerPartialMock = new PartialMockOA_Dll_Banner($this);

        $dllAdvertiserPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllAdvertiserPartialMock->setReturnValue('checkPermissions', true);
        $dllAdvertiserPartialMock->expectCallCount('checkPermissions', 3);

        $dllCampaignPartialMock->setReturnValue('checkPermissions', true);
        $dllCampaignPartialMock->expectCallCount('checkPermissions', 1);

        $dllBannerPartialMock->setReturnValue('checkPermissions', true);
        $dllBannerPartialMock->expectCallCount('checkPermissions', 12);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            $dllCampaignPartialMock->modify($oCampaignInfo),
            $dllCampaignPartialMock->getLastError(),
        );

        $oBannerInfo = new OA_Dll_BannerInfo();
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo),
            $dllBannerPartialMock->getLastError(),
        );

        // Modify
        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo),
            $dllBannerPartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            $dllBannerPartialMock->delete($oBannerInfo->bannerId),
            $dllBannerPartialMock->getLastError(),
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
            $dllBannerPartialMock->modify($oBannerInfo2),
            $dllBannerPartialMock->getLastError(),
        );

        $doBanners = OA_Dal::staticGetDO('banners', $oBannerInfo2->bannerId);
        $this->assertEqual($doBanners->width, 1);
        $this->assertEqual($doBanners->height, 1);
        $this->assertEqual($doBanners->contenttype, 'gif');

        $doImages = OA_Dal::staticGetDO('images', $doBanners->filename);
        $this->assertEqual($doImages->contents, $this->binaryGif);

        // Add gif (Web stored)
        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->campaignId = $oCampaignInfo->campaignId;
        $oBannerInfo2->storageType = 'web';
        $oBannerInfo2->aImage = [
            'filename' => '1x1.gif',
            'content' => $this->binaryGif,
        ];

        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo2),
            $dllBannerPartialMock->getLastError(),
        );

        $doBanners = OA_Dal::staticGetDO('banners', $oBannerInfo2->bannerId);
        $this->assertEqual($doBanners->width, 1);
        $this->assertEqual($doBanners->height, 1);
        $this->assertEqual($doBanners->contenttype, 'gif');

        $img = $GLOBALS['_MAX']['CONF']['store']['webDir'] . '/' . $doBanners->filename;
        $this->assertEqual(file_get_contents($img), $this->binaryGif);

        $this->assertTrue(unlink($img));

        // Modify to different gif
        $oBannerInfo2 = new OA_Dll_BannerInfo();
        $oBannerInfo2->bannerId = (int) $doBanners->bannerid;
        $oBannerInfo2->aImage = [
            'filename' => 'foo.gif',
            'content' => $this->binaryGif,
        ];

        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo2),
            $dllBannerPartialMock->getLastError(),
        );

        $doBanners = OA_Dal::staticGetDO('banners', $oBannerInfo2->bannerId);
        $this->assertEqual($doBanners->width, 1);
        $this->assertEqual($doBanners->height, 1);
        $this->assertEqual($doBanners->contenttype, 'gif');

        $img = $GLOBALS['_MAX']['CONF']['store']['webDir'] . '/' . $doBanners->filename;
        $this->assertEqual(file_get_contents($img), $this->binaryGif);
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

        $dllBannerPartialMock->tally();
    }

    public function testGetLinkedBannersByZone()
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

        $dllBanner = new PartialMockOA_Dll_Banner($this);
        $dllBanner->setReturnValue('checkPermissions', true);
        $dllBanner->expectCallCount('checkPermissions', 1);

        $aBannerList = null;
        $this->assertTrue($dllBanner->getLinkedBannersByZone($zoneId, $aBannerList));
        $this->assertEqual(count($aBannerList), 1);
        $this->assertEqual($aBannerList[0]->bannerId, $bannerId);
        $this->assertNotEqual($aBannerList[0]->bannerId, $otherBannerId);

        $aBannerList = null;
        $invalidIdDllBanner = new OA_Dll_Banner();
        $this->assertFalse($invalidIdDllBanner->getLinkedBannersByZone(-1, $aBannerList));
        $this->assertEqual($aBannerList, []);
        $this->assertEqual($invalidIdDllBanner->getLastError(), 'Unknown zoneId Error');
        $dllBanner->tally();
    }

    /**
     * A method to test Modify, moving the banner to a new campaign.
     */
    public function testAddModifyNoCampaignPermissions()
    {
        $dllAdvertiserPartialMock = new PartialMockOA_Dll_Advertiser_BannerTest($this);
        $dllCampaignPartialMock = new PartialMockOA_Dll_Campaign_BannerTest($this);
        $dllBannerPartialMock = new PartialMockOA_Dll_Banner($this);

        $dllAdvertiserPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllAdvertiserPartialMock->setReturnValue('checkPermissions', true);
        $dllCampaignPartialMock->setReturnValue('checkPermissions', true);

        for ($i = 0; $i < 6; $i++) {
            // Fail the first and last check
            $dllBannerPartialMock->setReturnValueAt($i, 'checkPermissions', !in_array($i, [0, 5]));
        }

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            $dllCampaignPartialMock->modify($oCampaignInfo),
            $dllCampaignPartialMock->getLastError(),
        );

        $oBannerInfo = new OA_Dll_BannerInfo();
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        // Add, failing
        $this->assertFalse($dllBannerPartialMock->modify($oBannerInfo));

        // Add, success
        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo),
            $dllBannerPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $dllCampaignPartialMock->modify($oCampaignInfo);

        // Move banner
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo),
            $dllBannerPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $dllCampaignPartialMock->modify($oCampaignInfo);

        // Move banner w/ failing permissions check
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertFalse($dllBannerPartialMock->modify($oBannerInfo));

        $dllBannerPartialMock->tally();
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList()
    {
        $dllAdvertiserPartialMock = new PartialMockOA_Dll_Advertiser_BannerTest($this);
        $dllCampaignPartialMock = new PartialMockOA_Dll_Campaign_BannerTest($this);
        $dllBannerPartialMock = new PartialMockOA_Dll_Banner($this);

        $dllAdvertiserPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllAdvertiserPartialMock->setReturnValue('checkPermissions', true);
        $dllAdvertiserPartialMock->expectCallCount('checkPermissions', 3);

        $dllCampaignPartialMock->setReturnValue('checkPermissions', true);
        $dllCampaignPartialMock->expectCallCount('checkPermissions', 1);

        $dllBannerPartialMock->setReturnValue('checkPermissions', true);
        $dllBannerPartialMock->expectCallCount('checkPermissions', 6);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $this->assertTrue(
            $dllCampaignPartialMock->modify($oCampaignInfo),
            $dllCampaignPartialMock->getLastError(),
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
            $dllBannerPartialMock->modify($oBannerInfo1),
            $dllBannerPartialMock->getLastError(),
        );

        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo2),
            $dllBannerPartialMock->getLastError(),
        );

        $oBannerInfo1Get = null;
        $oBannerInfo2Get = null;
        // Get
        $this->assertTrue(
            $dllBannerPartialMock->getBanner(
                $oBannerInfo1->bannerId,
                $oBannerInfo1Get,
            ),
            $dllBannerPartialMock->getLastError(),
        );
        $this->assertTrue(
            $dllBannerPartialMock->getBanner(
                $oBannerInfo2->bannerId,
                $oBannerInfo2Get,
            ),
            $dllBannerPartialMock->getLastError(),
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
            $dllBannerPartialMock->getBannerListByCampaignId(
                $oCampaignInfo->campaignId,
                $aBannerList,
            ),
            $dllBannerPartialMock->getLastError(),
        );
        $this->assertEqual(
            count($aBannerList) == 2,
            '2 records should be returned',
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
            $dllBannerPartialMock->delete($oBannerInfo1->bannerId),
            $dllBannerPartialMock->getLastError(),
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

        $dllBannerPartialMock->tally();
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
        $dllAdvertiserPartialMock = new PartialMockOA_Dll_Advertiser_BannerTest($this);
        $dllCampaignPartialMock = new PartialMockOA_Dll_Campaign_BannerTest($this);
        $dllBannerPartialMock = new PartialMockOA_Dll_Banner($this);

        $dllAdvertiserPartialMock->setReturnValue('getDefaultAgencyId', $this->agencyId);
        $dllAdvertiserPartialMock->setReturnValue('checkPermissions', true);
        $dllAdvertiserPartialMock->expectCallCount('checkPermissions', 3);

        $dllCampaignPartialMock->setReturnValue('checkPermissions', true);
        $dllCampaignPartialMock->expectCallCount('checkPermissions', 1);

        $dllBannerPartialMock->setReturnValue('checkPermissions', true);
        $dllBannerPartialMock->expectCallCount('checkPermissions', 5);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            $dllCampaignPartialMock->modify($oCampaignInfo),
            $dllCampaignPartialMock->getLastError(),
        );

        $oBannerInfo = new OA_Dll_BannerInfo();
        $oBannerInfo->campaignId = $oCampaignInfo->campaignId;

        $this->assertTrue(
            $dllBannerPartialMock->modify($oBannerInfo),
            $dllBannerPartialMock->getLastError(),
        );

        // Get no data
        $rsBannerStatistics = null;
        $this->assertTrue($dllBannerPartialMock->$methodName(
            $oBannerInfo->bannerId,
            new Date('2001-12-01'),
            new Date('2007-09-19'),
            false,
            $rsBannerStatistics,
        ), $dllBannerPartialMock->getLastError());

        $this->assertTrue(isset($rsBannerStatistics));
        if (is_array($rsBannerStatistics)) {
            $this->assertEqual(count($rsBannerStatistics), 0, 'No records should be returned');
        } else {
            $this->assertEqual($rsBannerStatistics->getRowCount(), 0, 'No records should be returned');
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
            $dllBannerPartialMock->delete($oBannerInfo->bannerId),
            $dllBannerPartialMock->getLastError(),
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

        $dllBannerPartialMock->tally();
    }

    /**
     * A method to test getBannerDailyStatistics.
     */
    public function testDailyStatistics()
    {
        $this->_testStatistics('getBannerDailyStatistics');
    }

    /**
     * A method to test getBannerHourlyStatistics.
     */
    public function testHourlyStatistics()
    {
        $this->_testStatistics('getBannerHourlyStatistics');
    }

    /**
     * A method to test getBannerPublisherStatistics.
     */
    public function testPublisherStatistics()
    {
        $this->_testStatistics('getBannerPublisherStatistics');
    }

    /**
     * A method to test getBannerZoneStatistics.
     */
    public function testZoneStatistics()
    {
        $this->_testStatistics('getBannerZoneStatistics');
    }

    /**
     * Advertiser users need the activate/deactivate permissions to change
     * the status of a banner, on top of the edit one.
     */
    public function testModifyStatusAdvertiserPermissions()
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
            $this->assertTrue($dllBanner->modify($oBannerInfo), $dllBanner->getLastError());

            // Deactivate, denied
            $oBannerInfo = new OA_Dll_BannerInfo();
            $oBannerInfo->bannerId = $bannerId;
            $oBannerInfo->status = OA_ENTITY_STATUS_PAUSED;
            $this->assertFalse($dllBanner->modify($oBannerInfo));
            $this->assertEqual(OA_ENTITY_STATUS_RUNNING, OA_Dal::staticGetDO('banners', $bannerId)->status);

            // Deactivate, allowed
            $this->_setPermission($doClients->account_id, $userId, OA_PERM_BANNER_DEACTIVATE, 1);
            $this->assertTrue($dllBanner->modify($oBannerInfo), $dllBanner->getLastError());
            $this->assertEqual(OA_ENTITY_STATUS_PAUSED, OA_Dal::staticGetDO('banners', $bannerId)->status);

            // Activate, denied
            $oBannerInfo->status = OA_ENTITY_STATUS_RUNNING;
            $this->assertFalse($dllBanner->modify($oBannerInfo));
            $this->assertEqual(OA_ENTITY_STATUS_PAUSED, OA_Dal::staticGetDO('banners', $bannerId)->status);

            // Activate, allowed
            $this->_setPermission($doClients->account_id, $userId, OA_PERM_BANNER_ACTIVATE, 1);
            $this->assertTrue($dllBanner->modify($oBannerInfo), $dllBanner->getLastError());
            $this->assertEqual(OA_ENTITY_STATUS_RUNNING, OA_Dal::staticGetDO('banners', $bannerId)->status);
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
