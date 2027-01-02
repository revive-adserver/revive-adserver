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

use DataGenerator;
use Date;
use OA_Dal;
use OA_Dll_Agency;
use OA_Dll_AgencyInfo;
use OA_Dll_Publisher;
use OA_Dll_PublisherInfo;
use PHPUnit\Framework\Attributes\Group;

require_once MAX_PATH . '/lib/OA/Dll/Agency.php';
require_once MAX_PATH . '/lib/OA/Dll/AgencyInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/Publisher.php';
require_once MAX_PATH . '/lib/OA/Dll/PublisherInfo.php';
/**
 * A class for testing DLL Publisher methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class PublisherTest extends DllTestCase
{
    /**
     * @var int
     */
    public $agencyId;

    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown publisherId Error';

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

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllPublisherPartialMock->expects($this->exactly(10))->method('checkPermissions')->willReturn(true);

        $oPublisherInfo = new OA_Dll_PublisherInfo();

        $oPublisherInfo->publisherName = 'test Publisher';
        $oPublisherInfo->agencyId = $this->agencyId;

        // Add
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->modify($oPublisherInfo),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        $this->assertTrue((bool) $oPublisherInfo->accountId);

        // Modify
        $oPublisherInfo->publisherName = 'modified Publisher';

        $this->assertTrue(
            (bool) $dllPublisherPartialMock->modify($oPublisherInfo),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->delete($oPublisherInfo->publisherId),
            (string) $dllPublisherPartialMock->getLastError(),
        );
        $doAccounts = OA_Dal::factoryDO('accounts');
        $this->assertFalse((bool) $doAccounts->get($oPublisherInfo->accountId), 'Publisher account should be deleted.');

        // Modify not existing id
        $this->assertTrue(
            (!$dllPublisherPartialMock->modify($oPublisherInfo) &&
                          $dllPublisherPartialMock->getLastError() ==
                            $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllPublisherPartialMock->delete($oPublisherInfo->publisherId) &&
             $dllPublisherPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test that adding requires an agency, which the admin
     * account, unlike a manager one, has no default for.
     */
    /**
     * Only the name of a website is required, the rest can be left or made empty
     */
    public function testOptionalDetails(): void
    {
        $dllPublisher = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions']);
        $dllPublisher->method('checkPermissions')->willReturn(true);

        $oPublisher = new OA_Dll_PublisherInfo();
        $oPublisher->publisherName = 'Website';
        $oPublisher->agencyId = $this->agencyId;
        $oPublisher->contactName = $oPublisher->emailAddress = $oPublisher->website = '';
        $this->assertTrue((bool) $dllPublisher->modify($oPublisher), (string) $dllPublisher->getLastError());

        $oPublisher->contactName = 'Contact';
        $oPublisher->emailAddress = 'name@example.com';
        $oPublisher->website = 'https://example.com';
        $this->assertTrue((bool) $dllPublisher->modify($oPublisher), (string) $dllPublisher->getLastError());

        $oPublisher->contactName = $oPublisher->emailAddress = $oPublisher->website = '';
        $this->assertTrue((bool) $dllPublisher->modify($oPublisher), (string) $dllPublisher->getLastError());
        $doAffiliates = OA_Dal::staticGetDO('affiliates', $oPublisher->publisherId);
        $this->assertSame(['', '', ''], [(string) $doAffiliates->contact, (string) $doAffiliates->email, (string) $doAffiliates->website]);

        $oPublisher->emailAddress = 'not an email';
        $this->assertFalse((bool) $dllPublisher->modify($oPublisher));
    }

    public function testAddRequiresAgency(): void
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions']);
        $dllPublisherPartialMock->method('checkPermissions')->willReturn(true);

        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = 'test Publisher';

        $this->assertFalse((bool) $dllPublisherPartialMock->modify($oPublisherInfo));
        $this->assertEquals("Field 'agencyId' is required", $dllPublisherPartialMock->getLastError());
        $this->assertFalse(isset($oPublisherInfo->publisherId));

        $oPublisherInfo = new OA_Dll_PublisherInfo();
        $oPublisherInfo->publisherName = 'test Publisher';
        $oPublisherInfo->agencyId = $this->agencyId;
        $this->assertTrue((bool) $dllPublisherPartialMock->modify($oPublisherInfo), (string) $dllPublisherPartialMock->getLastError());
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions', 'getDefaultAgencyId']);
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllPublisherPartialMock->expects($this->exactly(10))->method('checkPermissions')->willReturn(true);

        $dllAgencyPartialMock->expects($this->once())->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();
        $oAgencyInfo->agencyName = 'agency name';
        $oAgencyInfo->password = 'password';
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($oAgencyInfo->agencyId);

        $oPublisherInfo1 = new OA_Dll_PublisherInfo();
        $oPublisherInfo1->agencyId = $oAgencyInfo->agencyId;
        $oPublisherInfo1->publisherName = 'test name 1';
        $oPublisherInfo1->contactName = 'contact';
        $oPublisherInfo1->emailAddress = 'name@domain.com';

        $oPublisherInfo2 = new OA_Dll_PublisherInfo();
        $oPublisherInfo2->agencyId = $oAgencyInfo->agencyId;
        $oPublisherInfo2->publisherName = 'test name 2';
        // Add
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->modify($oPublisherInfo1),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        $this->assertTrue(
            (bool) $dllPublisherPartialMock->modify($oPublisherInfo2),
            (string) $dllPublisherPartialMock->getLastError(),
        );
        $this->assertTrue((bool) $oPublisherInfo1->accountId);
        $this->assertTrue((bool) $oPublisherInfo2->accountId);

        $oPublisherInfo1Get = null;
        $oPublisherInfo2Get = null;
        // Get
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->getPublisher(
                $oPublisherInfo1->publisherId,
                $oPublisherInfo1Get,
            ),
            (string) $dllPublisherPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->getPublisher(
                $oPublisherInfo2->publisherId,
                $oPublisherInfo2Get,
            ),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oPublisherInfo1, $oPublisherInfo1Get, 'publisherName');
        $this->assertFieldEqual($oPublisherInfo1, $oPublisherInfo1Get, 'contactName');
        $this->assertFieldEqual($oPublisherInfo1, $oPublisherInfo1Get, 'emailAddress');
        $this->assertFalse(
            isset($oPublisherInfo1Get->password),
            'Field \'password\' must be null',
        );
        $this->assertFieldEqual($oPublisherInfo2, $oPublisherInfo2Get, 'publisherName');

        // Get List
        $aPublisherList = [];
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->getPublisherListByAgencyId(
                $oAgencyInfo->agencyId,
                $aPublisherList,
            ),
            (string) $dllPublisherPartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aPublisherList) == 2,
        );
        $oPublisherInfo1Get = $aPublisherList[0];
        $oPublisherInfo2Get = $aPublisherList[1];
        if ($oPublisherInfo1->publisherId == $oPublisherInfo2Get->publisherId) {
            $oPublisherInfo1Get = $aPublisherList[1];
            $oPublisherInfo2Get = $aPublisherList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oPublisherInfo1, $oPublisherInfo1Get, 'publisherName');
        $this->assertFieldEqual($oPublisherInfo2, $oPublisherInfo2Get, 'publisherName');
        $this->assertTrue((bool) $oPublisherInfo1->accountId);
        $this->assertTrue((bool) $oPublisherInfo2->accountId);


        // Delete
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->delete($oPublisherInfo1->publisherId),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllPublisherPartialMock->getPublisher(
                $oPublisherInfo1->publisherId,
                $oPublisherInfo1Get,
            ) &&
                          $dllPublisherPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Method to run all tests for publisher statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllPublisherPartialMock = $this->createPartialMock(OA_Dll_Publisher::class, ['checkPermissions', 'getDefaultAgencyId']);

        $dllPublisherPartialMock->method('getDefaultAgencyId')->willReturn($this->agencyId);
        $dllPublisherPartialMock->expects($this->exactly(7))->method('checkPermissions')->willReturn(true);

        $oPublisherInfo = new OA_Dll_PublisherInfo();

        $oPublisherInfo->publisherName = 'test Publisher';
        $oPublisherInfo->agencyId = $this->agencyId;

        // Add
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->modify($oPublisherInfo),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        // Get no data
        $rsPublisherStatistics = null;
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->$methodName(
                $oPublisherInfo->publisherId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsPublisherStatistics,
            ),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        $this->assertTrue(isset($rsPublisherStatistics));
        if (is_array($rsPublisherStatistics)) {
            $this->assertEquals(0, count($rsPublisherStatistics), 'No records should be returned');
        } else {
            $this->assertEquals(0, $rsPublisherStatistics->getRowCount(), 'No records should be returned');
        }

        // Test for wrong date order
        $rsPublisherStatistics = null;
        $this->assertTrue(
            (!$dllPublisherPartialMock->$methodName(
                $oPublisherInfo->publisherId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsPublisherStatistics,
            ) &&
            $dllPublisherPartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllPublisherPartialMock->delete($oPublisherInfo->publisherId),
            (string) $dllPublisherPartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsPublisherStatistics = null;
        $this->assertTrue(
            (!$dllPublisherPartialMock->$methodName(
                $oPublisherInfo->publisherId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsPublisherStatistics,
            ) &&
            $dllPublisherPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test getPublisherDailyStatistics.
     */
    public function testDailyStatistics(): void
    {
        $this->_testStatistics('getPublisherDailyStatistics');
    }

    /**
     * A method to test getPublisherHourlyStatistics.
     */
    public function testHourlyStatistics(): void
    {
        $this->_testStatistics('getPublisherHourlyStatistics');
    }

    /**
     * A method to test getPublisherZoneStatistics.
     */
    public function testZoneStatistics(): void
    {
        $this->_testStatistics('getPublisherZoneStatistics');
    }

    /**
     * A method to test getPublisherAdvertiserStatistics.
     */
    public function testAdvertiserStatistics(): void
    {
        $this->_testStatistics('getPublisherAdvertiserStatistics');
    }

    /**
     * A method to test getPublisherCampaignStatistics.
     */
    public function testCampaignStatistics(): void
    {
        $this->_testStatistics('getPublisherCampaignStatistics');
    }

    /**
     * A method to test getPublisherBannerStatistics.
     */
    public function testBannerStatistics(): void
    {
        $this->_testStatistics('getPublisherBannerStatistics');
    }
}
