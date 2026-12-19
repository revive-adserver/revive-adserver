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

use PHPUnit\Framework\Attributes\Group;
use DataGenerator;
use OA_Dll_Advertiser;
use OA_Dll_Campaign;
use OA_Dll_AdvertiserInfo;
use OA_Dll_CampaignInfo;
use Date;
use MDB2_Result_Common;
use OA_Dal;

require_once MAX_PATH . '/lib/OA/Dll/Advertiser.php';
require_once MAX_PATH . '/lib/OA/Dll/AdvertiserInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Campaign.php';
require_once MAX_PATH . '/lib/OA/Dll/CampaignInfo.php';
/**
 * A class for testing DLL Campaign methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class CampaignTest extends DllTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown campaignId Error';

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
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllCampaignPartialMock->expects($this->exactly(7))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Modify
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->delete($oCampaignInfo->campaignId),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllCampaignPartialMock->modify($oCampaignInfo) &&
                          $dllCampaignPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllCampaignPartialMock->delete($oCampaignInfo->campaignId) &&
                           $dllCampaignPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test Modify, moving the campaign to a new advertiser.
     */
    public function testAddModifyNoAdvertiserPermissions(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->method('checkPermissions')->willReturn(true);

        // Fail the first and last check
        $dllCampaignPartialMock->method('checkPermissions')->willReturnOnConsecutiveCalls(false, true, true, true, true, false);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'Advertiser 1';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add, failing
        $this->assertFalse((bool) $dllCampaignPartialMock->modify($oCampaignInfo));

        // Add, success
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'Advertiser 2';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        // Move campaign
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'Advertiser 3';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        // Move campaign w/ failing permissions check
        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        $this->assertFalse((bool) $dllCampaignPartialMock->modify($oCampaignInfo));
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllCampaignPartialMock->expects($this->exactly(6))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        $oCampaignInfo1 = new OA_Dll_CampaignInfo();
        $oCampaignInfo1->campaignName = 'test name 1';
        $oCampaignInfo1->impressions = 10;
        $oCampaignInfo1->clicks = 2;
        $oCampaignInfo1->priority = 5;
        $oCampaignInfo1->weight = 0;
        $oCampaignInfo1->advertiserId = $oAdvertiserInfo->advertiserId;

        $oCampaignInfo2 = new OA_Dll_CampaignInfo();
        $oCampaignInfo2->campaignName = 'test name 2';
        $oCampaignInfo2->startDate = new Date('2001-01-01 00:00:00');
        $oCampaignInfo2->endDate = new Date('2021-01-01 23:59:59');
        $oCampaignInfo2->advertiserId = $oAdvertiserInfo->advertiserId;
        // Add
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo1),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo2),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $oCampaignInfo1Get = null;
        $oCampaignInfo2Get = null;
        // Get
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->getCampaign(
                $oCampaignInfo1->campaignId,
                $oCampaignInfo1Get,
            ),
            (string) $dllCampaignPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->getCampaign(
                $oCampaignInfo2->campaignId,
                $oCampaignInfo2Get,
            ),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'campaignName');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'startDate');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'endDate');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'impressions');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'clicks');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'priority');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'weight');
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'advertiserId');
        $this->assertFieldEqual($oCampaignInfo2, $oCampaignInfo2Get, 'campaignName');
        $this->assertFieldEqual($oCampaignInfo2, $oCampaignInfo2Get, 'startDate');
        $this->assertFieldEqual($oCampaignInfo2, $oCampaignInfo2Get, 'endDate');

        // Get List
        $aCampaignList = [];
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->getCampaignListByAdvertiserId(
                $oAdvertiserInfo->advertiserId,
                $aCampaignList,
            ),
            (string) $dllCampaignPartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aCampaignList) == 2,
        );
        $oCampaignInfo1Get = $aCampaignList[0];
        $oCampaignInfo2Get = $aCampaignList[1];
        if ($oCampaignInfo1->campaignId == $oCampaignInfo2Get->campaignId) {
            $oCampaignInfo1Get = $aCampaignList[1];
            $oCampaignInfo2Get = $aCampaignList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oCampaignInfo1, $oCampaignInfo1Get, 'campaignName');
        $this->assertFieldEqual($oCampaignInfo2, $oCampaignInfo2Get, 'campaignName');


        // Delete
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->delete($oCampaignInfo1->campaignId),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllCampaignPartialMock->getCampaign(
                $oCampaignInfo1->campaignId,
                $oCampaignInfo1Get,
            ) &&
                          $dllCampaignPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Method to run all tests for campaign statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(3))->method('checkPermissions')->willReturn(true);

        $dllCampaignPartialMock->expects($this->exactly(5))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser name';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        $dllAdvertiserPartialMock->modify($oAdvertiserInfo);

        $oCampaignInfo = new OA_Dll_CampaignInfo();

        $oCampaignInfo->advertiserId = $oAdvertiserInfo->advertiserId;

        // Add
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Get no data
        $rsCampaignStatistics = null;
        $this->assertTrue((bool) $dllCampaignPartialMock->$methodName(
            $oCampaignInfo->campaignId,
            new Date('2001-12-01'),
            new Date('2007-09-19'),
            false,
            $rsCampaignStatistics,
        ), (string) $dllCampaignPartialMock->getLastError());

        $this->assertTrue(isset($rsCampaignStatistics));

        // Handle array result sets
        if (is_array($rsCampaignStatistics)) {
            $this->assertEquals(0, count($rsCampaignStatistics), 'No records should be returned');

            // Handle MDB2 result sets
        } elseif ($rsCampaignStatistics instanceof MDB2_Result_Common) {
            $this->assertEquals(0, $rsCampaignStatistics->numRows(), 'No records should be returned');

            // Handle DBC (deprecated) result sets
        } else {
            $this->assertEquals(0, $rsCampaignStatistics->getRowCount(), 'No records should be returned');
        }

        // Test for wrong date order
        $rsCampaignStatistics = null;
        $this->assertTrue(
            (!$dllCampaignPartialMock->$methodName(
                $oCampaignInfo->campaignId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsCampaignStatistics,
            ) &&
            $dllCampaignPartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllCampaignPartialMock->delete($oCampaignInfo->campaignId),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsCampaignStatistics = null;
        $this->assertTrue(
            (!$dllCampaignPartialMock->$methodName(
                $oCampaignInfo->campaignId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsCampaignStatistics,
            ) &&
            $dllCampaignPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test that a zero date removes the start and end dates (#432).
     */
    public function testModifyRemoveDates(): void
    {
        $dllCampaignPartialMock = $this->createPartialMock(OA_Dll_Campaign::class, ['checkPermissions']);
        $dllCampaignPartialMock->method('checkPermissions')->willReturn(true);

        $advertiserId = DataGenerator::generateOne('clients');

        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->campaignName = 'test dates';
        $oCampaignInfo->advertiserId = $advertiserId;
        $oCampaignInfo->startDate = new Date('2001-01-01');
        $oCampaignInfo->endDate = new Date('2031-01-01');

        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $doCampaigns = OA_Dal::staticGetDO('campaigns', $oCampaignInfo->campaignId);
        $this->assertNotNull($doCampaigns->activate_time);
        $this->assertNotNull($doCampaigns->expire_time);

        // Remove the end date only
        $oCampaignInfo = new OA_Dll_CampaignInfo();
        $oCampaignInfo->campaignId = (int) $doCampaigns->campaignid;
        $oCampaignInfo->endDate = new Date('0000-00-00');

        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $doCampaigns = OA_Dal::staticGetDO('campaigns', $oCampaignInfo->campaignId);
        $this->assertNotNull($doCampaigns->activate_time);
        $this->assertNull($doCampaigns->expire_time);

        // Remove the start date
        $oCampaignInfo->endDate = null;
        $oCampaignInfo->startDate = new Date('0000-00-00');

        $this->assertTrue(
            (bool) $dllCampaignPartialMock->modify($oCampaignInfo),
            (string) $dllCampaignPartialMock->getLastError(),
        );

        $doCampaigns = OA_Dal::staticGetDO('campaigns', $oCampaignInfo->campaignId);
        $this->assertNull($doCampaigns->activate_time);
        $this->assertNull($doCampaigns->expire_time);

        // Get returns no dates
        $oCampaignInfoGet = null;
        $this->assertTrue((bool) $dllCampaignPartialMock->getCampaign($oCampaignInfo->campaignId, $oCampaignInfoGet));
        $this->assertFalse(isset($oCampaignInfoGet->startDate));
        $this->assertFalse(isset($oCampaignInfoGet->endDate));
    }

    /**
     * A method to test getCampaignZoneStatistics.
     */
    public function testDailyStatistics(): void
    {
        $this->_testStatistics('getCampaignDailyStatistics');
    }

    /**
     * A method to test getCampaignZoneStatistics.
     */
    public function testHourlyStatistics(): void
    {
        $this->_testStatistics('getCampaignHourlyStatistics');
    }

    /**
     * A method to test getCampaignZoneStatistics.
     */
    public function testBannerStatistics(): void
    {
        $this->_testStatistics('getCampaignBannerStatistics');
    }

    /**
     * A method to test getCampaignZoneStatistics.
     */
    public function testPublisherStatistics(): void
    {
        $this->_testStatistics('getCampaignPublisherStatistics');
    }

    /**
     * A method to test getCampaignZoneStatistics.
     */
    public function testZoneStatistics(): void
    {
        $this->_testStatistics('getCampaignZoneStatistics');
    }

    public function testConversionStatistics(): void
    {
        $this->_testStatistics('getCampaignConversionStatistics');
    }
}
