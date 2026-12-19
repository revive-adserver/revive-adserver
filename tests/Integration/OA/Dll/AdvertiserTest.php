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
use OA_Dll_AdvertiserInfo;
use OA_Dal;
use OA_Dll_Agency;
use OA_Dll_AgencyInfo;
use Date;

require_once MAX_PATH . '/lib/OA/Dll/Agency.php';
require_once MAX_PATH . '/lib/OA/Dll/AgencyInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Advertiser.php';
require_once MAX_PATH . '/lib/OA/Dll/AdvertiserInfo.php';
/**
 * A class for testing DLL Advertiser methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class AdvertiserTest extends DllTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown advertiserId Error';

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

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(10))->method('checkPermissions')->willReturn(true);


        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();

        $oAdvertiserInfo->advertiserName = 'test Advertiser';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        // Add
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $this->assertTrue((bool) $oAdvertiserInfo->accountId);

        // Modify
        $oAdvertiserInfo->advertiserName = 'modified Advertiser';

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->delete($oAdvertiserInfo->advertiserId),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );
        $doAccounts = OA_Dal::factoryDO('accounts');
        $this->assertFalse((bool) $doAccounts->get($oAdvertiserInfo->accountId), 'Advertiser account should be deleted.');

        // Modify not existing id
        $this->assertTrue(
            (!$dllAdvertiserPartialMock->modify($oAdvertiserInfo) &&
                          $dllAdvertiserPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllAdvertiserPartialMock->delete($oAdvertiserInfo->advertiserId) &&
                           $dllAdvertiserPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test that adding requires an agency, which the admin
     * account, unlike a manager one, has no default for.
     */
    public function testAddRequiresAgency(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions']);
        $dllAdvertiserPartialMock->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser';

        $this->assertFalse((bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo));
        $this->assertEquals("Field 'agencyId' is required", $dllAdvertiserPartialMock->getLastError());
        $this->assertFalse(isset($oAdvertiserInfo->advertiserId));

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo->advertiserName = 'test Advertiser';
        $oAdvertiserInfo->agencyId = $this->agencyId;
        $this->assertTrue((bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo), (string) $dllAdvertiserPartialMock->getLastError());
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->once())->method('checkPermissions')->willReturn(true);

        $dllAdvertiserPartialMock->expects($this->exactly(10))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();
        $oAgencyInfo->agencyName = 'agency name';
        $oAgencyInfo->password = 'password';
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($oAgencyInfo->agencyId);

        $oAdvertiserInfo1 = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo1->agencyId = $oAgencyInfo->agencyId;
        $oAdvertiserInfo1->advertiserName = 'test name 1';
        $oAdvertiserInfo1->contactName = 'contact';
        $oAdvertiserInfo1->emailAddress = 'name@domain.com';

        $oAdvertiserInfo2 = new OA_Dll_AdvertiserInfo();
        $oAdvertiserInfo2->agencyId = $oAgencyInfo->agencyId;
        $oAdvertiserInfo2->advertiserName = 'test name 2';
        // Add
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo1),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo2),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );
        $this->assertTrue((bool) $oAdvertiserInfo1->accountId);
        $this->assertTrue((bool) $oAdvertiserInfo2->accountId);

        $oAdvertiserInfo1Get = null;
        $oAdvertiserInfo2Get = null;
        // Get
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->getAdvertiser(
                $oAdvertiserInfo1->advertiserId,
                $oAdvertiserInfo1Get,
            ),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->getAdvertiser(
                $oAdvertiserInfo2->advertiserId,
                $oAdvertiserInfo2Get,
            ),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oAdvertiserInfo1, $oAdvertiserInfo1Get, 'advertiserName');
        $this->assertFieldEqual($oAdvertiserInfo1, $oAdvertiserInfo1Get, 'contactName');
        $this->assertFieldEqual($oAdvertiserInfo1, $oAdvertiserInfo1Get, 'emailAddress');
        $this->assertFalse(
            isset($oAdvertiserInfo1Get->password),
            'Field \'password\' must be null',
        );
        $this->assertFieldEqual($oAdvertiserInfo2, $oAdvertiserInfo2Get, 'advertiserName');

        // Get List
        $aAdvertiserList = [];
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->getAdvertiserListByAgencyId(
                $oAgencyInfo->agencyId,
                $aAdvertiserList,
            ),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aAdvertiserList) == 2,
        );
        $oAdvertiserInfo1Get = $aAdvertiserList[0];
        $oAdvertiserInfo2Get = $aAdvertiserList[1];
        if ($oAdvertiserInfo1->advertiserId == $oAdvertiserInfo2Get->advertiserId) {
            $oAdvertiserInfo1Get = $aAdvertiserList[1];
            $oAdvertiserInfo2Get = $aAdvertiserList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oAdvertiserInfo1, $oAdvertiserInfo1Get, 'advertiserName');
        $this->assertFieldEqual($oAdvertiserInfo2, $oAdvertiserInfo2Get, 'advertiserName');
        $this->assertTrue((bool) $oAdvertiserInfo1->accountId);
        $this->assertTrue((bool) $oAdvertiserInfo2->accountId);


        // Delete
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->delete($oAdvertiserInfo1->advertiserId),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllAdvertiserPartialMock->getAdvertiser(
                $oAdvertiserInfo1->advertiserId,
                $oAdvertiserInfo1Get,
            ) &&
                          $dllAdvertiserPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Method to run all tests for advertiser statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllAdvertiserPartialMock = $this->createPartialMock(OA_Dll_Advertiser::class, ['checkPermissions', 'getDefaultAgencyId']);

        $dllAdvertiserPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllAdvertiserPartialMock->expects($this->exactly(7))->method('checkPermissions')->willReturn(true);

        $oAdvertiserInfo = new OA_Dll_AdvertiserInfo();

        $oAdvertiserInfo->advertiserName = 'test Advertiser';
        $oAdvertiserInfo->agencyId = $this->agencyId;

        // Add
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->modify($oAdvertiserInfo),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        // Get no data
        $rsAdvertiserStatistics = null;
        $this->assertTrue((bool) $dllAdvertiserPartialMock->$methodName(
            $oAdvertiserInfo->advertiserId,
            new Date('2001-12-01'),
            new Date('2007-09-19'),
            false,
            $rsAdvertiserStatistics,
        ), (string) $dllAdvertiserPartialMock->getLastError());

        $this->assertTrue(isset($rsAdvertiserStatistics));
        if (is_array($rsAdvertiserStatistics)) {
            $this->assertEquals(0, count($rsAdvertiserStatistics), 'No records should be returned');
        } else {
            $this->assertEquals(0, $rsAdvertiserStatistics->getRowCount(), 'No records should be returned');
        }

        // Test for wrong date order
        $rsAdvertiserStatistics = null;
        $this->assertTrue(
            (!$dllAdvertiserPartialMock->$methodName(
                $oAdvertiserInfo->advertiserId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsAdvertiserStatistics,
            ) &&
            $dllAdvertiserPartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllAdvertiserPartialMock->delete($oAdvertiserInfo->advertiserId),
            (string) $dllAdvertiserPartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsAdvertiserStatistics = null;
        $this->assertTrue(
            (!$dllAdvertiserPartialMock->$methodName(
                $oAdvertiserInfo->advertiserId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsAdvertiserStatistics,
            ) &&
            $dllAdvertiserPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test getAdvertiserDailyStatistics.
     */
    public function testDailyStatistics(): void
    {
        $this->_testStatistics('getAdvertiserDailyStatistics');
    }

    /**
     * A method to test getAdvertiserHourlyStatistics.
     */
    public function testHourlyStatistics(): void
    {
        $this->_testStatistics('getAdvertiserHourlyStatistics');
    }

    /**
     * A method to test getAdvertiserCampaignStatistics.
     */
    public function testCampaignStatistics(): void
    {
        $this->_testStatistics('getAdvertiserCampaignStatistics');
    }

    /**
     * A method to test getAdvertiserBannerStatistics.
     */
    public function testBannerStatistics(): void
    {
        $this->_testStatistics('getAdvertiserBannerStatistics');
    }

    /**
     * A method to test getAdvertiserPublisherStatistics.
     */
    public function testPublisherStatistics(): void
    {
        $this->_testStatistics('getAdvertiserPublisherStatistics');
    }

    /**
     * A method to test getAdvertiserZoneStatistics.
     */
    public function testZoneStatistics(): void
    {
        $this->_testStatistics('getAdvertiserZoneStatistics');
    }
}
