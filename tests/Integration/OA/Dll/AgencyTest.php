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
use OA_Dll_Agency;
use OA_Dll_AgencyInfo;
use OA_Dal;
use RV\Manager\PasswordManager;
use Date;

require_once MAX_PATH . '/lib/OA/Dll/Agency.php';
require_once MAX_PATH . '/lib/OA/Dll/AgencyInfo.php';
/**
 * A class for testing DLL Agency methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class AgencyTest extends DllTestCase
{
    /**
     * Errors
     *
     */
    public $unknownIdError = 'Unknown agencyId Error';
    public $duplicateAgencyNameError = 'Agency name must be unique';
    public $invalidLanguageError = 'Invalid language';
    public $invalidStatusError = 'Invalid status';

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * A method to test Add, Modify and Delete.
     */
    public function testAddModifyDelete(): void
    {
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->exactly(12))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();

        $oAgencyInfo->agencyName = 'testAgency';
        $oAgencyInfo->password = 'password';
        $oAgencyInfo->contactName = 'Mike';

        // Add
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $this->assertTrue((bool) $oAgencyInfo->accountId);
        $this->assertEquals(OA_ENTITY_STATUS_RUNNING, $oAgencyInfo->status);

        // Try adding a duplicate agency name.
        $oDupeAgencyInfo = new OA_Dll_AgencyInfo();
        $oDupeAgencyInfo->agencyName = $oAgencyInfo->agencyName;
        $oDupeAgencyInfo->password = $oAgencyInfo->password;
        $oDupeAgencyInfo->contactName = $oAgencyInfo->contactName;

        $this->assertTrue(
            ($dllAgencyPartialMock->modify($oDupeAgencyInfo) &&
            $dllAgencyPartialMock->getLastError() != $this->duplicateAgencyNameError),
            !$this->_getMethodShouldReturnError($this->duplicateAgencyNameError),
        );


        // Modify
        $oAgencyInfo->agencyName = 'modified Agency';

        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Try to modify to a duplicate agency name.
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oDupeAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );
        $oDupeAgencyInfo->agencyName = 'modified Agency';
        $this->assertTrue(
            ($dllAgencyPartialMock->modify($oDupeAgencyInfo) &&
            $dllAgencyPartialMock->getLastError() != $this->duplicateAgencyNameError),
            !$this->_getMethodShouldReturnError($this->duplicateAgencyNameError),
        );

        // Suspend
        $oAgencyInfo->status = OA_ENTITY_STATUS_PAUSED;
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Inactive
        $oAgencyInfo->status = OA_ENTITY_STATUS_INACTIVE;
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Unexpected status
        $oAgencyInfo->status = 99;
        $this->assertTrue(
            ($dllAgencyPartialMock->modify($oDupeAgencyInfo) &&
            $dllAgencyPartialMock->getLastError() != $this->invalidStatusError),
            !$this->_getMethodShouldReturnError($this->invalidStatusError),
        );

        // Delete (both of the agencies)
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->delete($oAgencyInfo->agencyId),
            (string) $dllAgencyPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->delete($oDupeAgencyInfo->agencyId),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllAgencyPartialMock->modify($oAgencyInfo) &&
                          $dllAgencyPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllAgencyPartialMock->delete($oAgencyInfo->agencyId) &&
                           $dllAgencyPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    public function testAddAgencyWithoutUser(): void
    {
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->exactly(2))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();

        $oAgencyInfo->agencyName = 'testAgency';
        //$oAgencyInfo->contactName = 'Bob';
        //$oAgencyInfo->userEmail = 'bob@example.com';
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $this->assertTrue((bool) $dllAgencyPartialMock->delete($oAgencyInfo->agencyId));

        DataGenerator::cleanUp(['agency', 'users']);
    }

    public function testAddAgencyWithUser(): void
    {
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->exactly(4))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();

        $oAgencyInfo->agencyName = 'testAgency';
        $oAgencyInfo->contactName = 'Bob';
        $oAgencyInfo->username = 'user';
        $oAgencyInfo->userEmail = 'bob@example.com';
        $oAgencyInfo->password = '';
        $oAgencyInfo->language = 'de';

        // Add user without password
        $this->assertFalse(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Add user with password
        $oAgencyInfo->password = 'pass';

        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $this->assertTrue((bool) $oAgencyInfo->accountId);
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->default_account_id = $oAgencyInfo->accountId;
        $doUsers->find(true);
        $this->assertEquals(1, $doUsers->count(), 'Should be one user found.');
        $this->assertEquals($oAgencyInfo->username, $doUsers->username, 'Username does not match.');
        $this->assertEquals($oAgencyInfo->userEmail, $doUsers->email_address, 'User email does not match.');
        $this->assertEquals($oAgencyInfo->language, $doUsers->language, 'Language does not match.');
        $userId = $doUsers->user_id;

        // Because the password gets unset.
        $this->assertTrue(PasswordManager::verifyPassword('pass', $doUsers->password), 'Password does not match.');

        $doAdvertiser = OA_Dal::factoryDO('clients');
        $doAdvertiser->agencyid = $oAgencyInfo->agencyId;
        $doAdvertiser->clientname = 'testAdvertiser';
        $this->assertTrue((bool) $doAdvertiser->insert());
        $advertiserAccountId = $doAdvertiser->account_id;

        $doPublisher = OA_Dal::factoryDO('affiliates');
        $doPublisher->agencyid = $oAgencyInfo->agencyId;
        $doPublisher->name = 'testPublisher';
        $this->assertTrue((bool) $doPublisher->insert());
        $publisherAccountId = $doPublisher->account_id;

        // Test a dodgy language
        $oBadLanguageInfo = clone $oAgencyInfo;

        $oBadLanguageInfo->language = 'BAD_LANGUAGE';
        $this->assertTrue(
            (!$dllAgencyPartialMock->modify($oBadLanguageInfo) &&
            $dllAgencyPartialMock->getLastError() == $this->invalidLanguageError),
            $this->_getMethodShouldReturnError($this->invalidLanguageError),
        );

        $this->assertTrue((bool) $dllAgencyPartialMock->delete($oAgencyInfo->agencyId));
        $doAccounts = OA_Dal::factoryDO('accounts');
        $this->assertFalse((bool) $doAccounts->get($oAgencyInfo->accountId), 'Agency account should be deleted.');
        $this->assertFalse((bool) $doAccounts->get($advertiserAccountId), 'Advertiser account should be deleted.');
        $this->assertFalse((bool) $doAccounts->get($publisherAccountId), 'Publisher account should be deleted.');
        $doUsers = OA_Dal::factoryDO('users');
        $this->assertFalse((bool) $doUsers->get($userId), 'Agency manager should be deleted.');

        DataGenerator::cleanUp(['agency', 'users']);
    }

    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->exactly(6))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo1 = new OA_Dll_AgencyInfo();
        $oAgencyInfo1->agencyName = 'test name 1';
        $oAgencyInfo1->contactName = 'contact';
        $oAgencyInfo1->password = 'password';
        $oAgencyInfo1->emailAddress = 'name@domain.com';

        $oAgencyInfo2 = new OA_Dll_AgencyInfo();
        $oAgencyInfo2->agencyName = 'test name 2';
        $oAgencyInfo2->password = 'password';
        // Add
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo1),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo2),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $oAgencyInfo1Get = null;
        $oAgencyInfo2Get = null;
        // Get
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->getAgency($oAgencyInfo1->agencyId, $oAgencyInfo1Get),
            (string) $dllAgencyPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->getAgency($oAgencyInfo2->agencyId, $oAgencyInfo2Get),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oAgencyInfo1, $oAgencyInfo1Get, 'agencyName');
        $this->assertFieldEqual($oAgencyInfo1, $oAgencyInfo1Get, 'contactName');
        $this->assertFieldEqual($oAgencyInfo1, $oAgencyInfo1Get, 'emailAddress');
        $this->assertNull(
            $oAgencyInfo1Get->password,
            'Field \'password\' must be null',
        );
        $this->assertFieldEqual($oAgencyInfo2, $oAgencyInfo2Get, 'agencyName');
        $this->assertTrue((bool) $oAgencyInfo1Get->accountId);
        $this->assertTrue((bool) $oAgencyInfo2Get->accountId);

        // Get List
        $aAgencyList = [];
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->getAgencyList($aAgencyList),
            (string) $dllAgencyPartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aAgencyList) == 2,
        );
        $oAgencyInfo1Get = $aAgencyList[0];
        $oAgencyInfo2Get = $aAgencyList[1];
        if ($oAgencyInfo1->agencyId == $oAgencyInfo2Get->agencyId) {
            $oAgencyInfo1Get = $aAgencyList[1];
            $oAgencyInfo2Get = $aAgencyList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oAgencyInfo1, $oAgencyInfo1Get, 'agencyName');
        $this->assertFieldEqual($oAgencyInfo2, $oAgencyInfo2Get, 'agencyName');
        $this->assertTrue((bool) $oAgencyInfo1Get->accountId);
        $this->assertTrue((bool) $oAgencyInfo2Get->accountId);


        // Delete
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->delete($oAgencyInfo1->agencyId),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllAgencyPartialMock->getAgency($oAgencyInfo1->agencyId, $oAgencyInfo1Get) &&
                          $dllAgencyPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * Method to run all tests for agency statistics
     *
     * @access private
     *
     * @param string $methodName  Method name in Dll
     */
    public function _testStatistics($methodName)
    {
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->exactly(5))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();

        $oAgencyInfo->agencyName = 'testAgency';
        $oAgencyInfo->password = 'password';

        // Add
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Get no data
        $rsAgencyStatistics = null;
        $this->assertTrue((bool) $dllAgencyPartialMock->$methodName(
            $oAgencyInfo->agencyId,
            new Date('2001-12-01'),
            new Date('2007-09-19'),
            false,
            $rsAgencyStatistics,
        ), (string) $dllAgencyPartialMock->getLastError());

        $this->assertTrue(isset($rsAgencyStatistics));
        if (is_array($rsAgencyStatistics)) {
            $this->assertEquals(0, count($rsAgencyStatistics), 'No records should be returned');
        } else {
            $this->assertEquals(0, $rsAgencyStatistics->getRowCount(), 'No records should be returned');
        }

        // Test for wrong date order
        $rsAgencyStatistics = null;
        $this->assertTrue(
            (!$dllAgencyPartialMock->$methodName(
                $oAgencyInfo->agencyId,
                new Date('2007-09-19'),
                new Date('2001-12-01'),
                false,
                $rsAgencyStatistics,
            ) &&
            $dllAgencyPartialMock->getLastError() == $this->wrongDateError),
            $this->_getMethodShouldReturnError($this->wrongDateError),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->delete($oAgencyInfo->agencyId),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        // Test statistics for not existing id
        $rsAgencyStatistics = null;
        $this->assertTrue(
            (!$dllAgencyPartialMock->$methodName(
                $oAgencyInfo->agencyId,
                new Date('2001-12-01'),
                new Date('2007-09-19'),
                false,
                $rsAgencyStatistics,
            ) &&
            $dllAgencyPartialMock->getLastError() == $this->unknownIdError),
            $this->_getMethodShouldReturnError($this->unknownIdError),
        );
    }

    /**
     * A method to test getAgencyDailyStatistics.
     */
    public function testDailyStatistics(): void
    {
        $this->_testStatistics('getAgencyDailyStatistics');
    }

    /**
     * A method to test getAgencyHourlyStatistics.
     */
    public function testHourlyStatistics(): void
    {
        $this->_testStatistics('getAgencyHourlyStatistics');
    }

    /**
     * A method to test getAgencyAdvertiserStatistics.
     */
    public function testAdvertiserStatistics(): void
    {
        $this->_testStatistics('getAgencyAdvertiserStatistics');
    }

    /**
     * A method to test getAgencyCampaignStatistics.
     */
    public function testCampaignStatistics(): void
    {
        $this->_testStatistics('getAgencyCampaignStatistics');
    }

    /**
     * A method to test getAgencyBannerStatistics.
     */
    public function testBannerStatistics(): void
    {
        $this->_testStatistics('getAgencyBannerStatistics');
    }

    /**
     * A method to test getAgencyPublisherStatistics.
     */
    public function testPublisherStatistics(): void
    {
        $this->_testStatistics('getAgencyPublisherStatistics');
    }

    /**
     * A method to test getAgencyZoneStatistics.
     */
    public function testZoneStatistics(): void
    {
        $this->_testStatistics('getAgencyZoneStatistics');
    }
}
