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
use OA_Dal;
use OA_Dll_User;
use OA_Dll_UserInfo;
use OA_Dll_Agency;
use OA_Dll_AgencyInfo;

require_once MAX_PATH . '/lib/OA/Dll/Agency.php';
require_once MAX_PATH . '/lib/OA/Dll/AgencyInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/User.php';
require_once MAX_PATH . '/lib/OA/Dll/UserInfo.php';
/**
 * A class for testing DLL User methods
 *
 * @package    OpenXDll
 * @subpackage TestSuite
 */
#[Group('dll')]
class UserTest extends DllTestCase
{
    /**
     * @var int
     */
    public $accountId;

    protected function setUp(): void
    {
        $agencyId = DataGenerator::generateOne('agency');
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $this->accountId = (int) $doAgency->account_id;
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
        $dllUserPartialMock = $this->createPartialMock(OA_Dll_User::class, ['checkPermissions']);

        $dllUserPartialMock->expects($this->exactly(7))->method('checkPermissions')->willReturn(true);


        $oUserInfo = new OA_Dll_UserInfo();
        $oUserInfo2 = new OA_Dll_UserInfo();

        $oUserInfo->contactName = 'test User';
        $oUserInfo->emailAddress = 'test@example.com';
        $oUserInfo->username = 'foo-' . time();
        $oUserInfo->defaultAccountId = $this->accountId;

        $oUserInfo2->contactName = 'test User 2';
        $oUserInfo2->emailAddress = 'test2@example.com';
        $oUserInfo2->username = $oUserInfo->username;
        $oUserInfo2->defaultAccountId = $this->accountId;

        // Add
        $this->assertTrue(
            (bool) $dllUserPartialMock->modify($oUserInfo),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Modify
        $oUserInfo->contactName = 'modified User';

        $this->assertTrue(
            (bool) $dllUserPartialMock->modify($oUserInfo),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Add a user with the same username
        $this->assertTrue(
            (!$dllUserPartialMock->modify($oUserInfo2) &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_USERNAME_NOT_UNIQUE),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_USERNAME_NOT_UNIQUE),
        );

        // Modify with short password
        $oUserInfo->password = 'foo';
        $this->assertTrue(
            (!$dllUserPartialMock->modify($oUserInfo) &&
                $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_PASSWORD_TOO_SHORT),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_PASSWORD_TOO_SHORT),
        );

        // Delete
        $this->assertTrue(
            (bool) $dllUserPartialMock->delete($oUserInfo->userId),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Modify not existing id
        $this->assertTrue(
            (!$dllUserPartialMock->modify($oUserInfo) &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_UNKNOWN_USER_ID),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_UNKNOWN_USER_ID),
        );

        // Delete not existing id
        $this->assertTrue(
            (!$dllUserPartialMock->delete($oUserInfo->userId) &&
                           $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_UNKNOWN_USER_ID),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_UNKNOWN_USER_ID),
        );
    }


    /**
     * A method to test get and getList method.
     */
    public function testGetAndGetList(): void
    {
        $dllUserPartialMock = $this->createPartialMock(OA_Dll_User::class, ['checkPermissions']);
        $dllAgencyPartialMock = $this->createPartialMock(OA_Dll_Agency::class, ['checkPermissions']);

        $dllAgencyPartialMock->expects($this->once())->method('checkPermissions')->willReturn(true);

        $dllUserPartialMock->expects($this->exactly(7))->method('checkPermissions')->willReturn(true);

        $oAgencyInfo = new OA_Dll_AgencyInfo();
        $oAgencyInfo->agencyName = 'agency name';
        $oAgencyInfo->password = 'password';
        $this->assertTrue(
            (bool) $dllAgencyPartialMock->modify($oAgencyInfo),
            (string) $dllAgencyPartialMock->getLastError(),
        );

        $oUserInfo1 = new OA_Dll_UserInfo();
        $oUserInfo1->contactName = 'test name 1';
        $oUserInfo1->emailAddress = 'name@domain.com';
        $oUserInfo1->username = 'user1-' . time();
        $oUserInfo1->defaultAccountId = $oAgencyInfo->accountId;

        $oUserInfo2 = new OA_Dll_UserInfo();
        $oUserInfo2->contactName = 'test name 2';
        $oUserInfo2->emailAddress = 'name@domain.com';
        $oUserInfo2->username = 'user2' . time();
        $oUserInfo2->defaultAccountId = $oAgencyInfo->accountId;

        // Add
        $this->assertTrue(
            (bool) $dllUserPartialMock->modify($oUserInfo1),
            (string) $dllUserPartialMock->getLastError(),
        );

        $this->assertTrue(
            (bool) $dllUserPartialMock->modify($oUserInfo2),
            (string) $dllUserPartialMock->getLastError(),
        );

        $oUserInfo1Get = null;
        $oUserInfo2Get = null;
        // Get
        $this->assertTrue(
            (bool) $dllUserPartialMock->getUser(
                $oUserInfo1->userId,
                $oUserInfo1Get,
            ),
            (string) $dllUserPartialMock->getLastError(),
        );
        $this->assertTrue(
            (bool) $dllUserPartialMock->getUser(
                $oUserInfo2->userId,
                $oUserInfo2Get,
            ),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Check field value
        $this->assertFieldEqual($oUserInfo1, $oUserInfo1Get, 'contactName');
        $this->assertFieldEqual($oUserInfo1, $oUserInfo1Get, 'emailAddress');
        $this->assertFieldEqual($oUserInfo1, $oUserInfo1Get, 'username');
        $this->assertFieldEqual($oUserInfo1, $oUserInfo1Get, 'defaultAccountId');

        $this->assertFieldEqual($oUserInfo2, $oUserInfo2Get, 'contactName');
        $this->assertFieldEqual($oUserInfo2, $oUserInfo2Get, 'emailAddress');
        $this->assertFieldEqual($oUserInfo2, $oUserInfo2Get, 'username');
        $this->assertFieldEqual($oUserInfo2, $oUserInfo2Get, 'defaultAccountId');

        // Get List
        $aUserList = [];
        $this->assertTrue(
            (bool) $dllUserPartialMock->getUserListByAccountId(
                $oAgencyInfo->accountId,
                $aUserList,
            ),
            (string) $dllUserPartialMock->getLastError(),
        );
        $this->assertEquals(
            '2 records should be returned',
            count($aUserList) == 2,
        );
        $oUserInfo1Get = $aUserList[0];
        $oUserInfo2Get = $aUserList[1];
        if ($oUserInfo1->userId == $oUserInfo2Get->userId) {
            $oUserInfo1Get = $aUserList[1];
            $oUserInfo2Get = $aUserList[0];
        }
        // Check field value from list
        $this->assertFieldEqual($oUserInfo1, $oUserInfo1Get, 'username');
        $this->assertFieldEqual($oUserInfo2, $oUserInfo2Get, 'username');


        // Delete
        $this->assertTrue(
            (bool) $dllUserPartialMock->delete($oUserInfo1->userId),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Get not existing id
        $this->assertTrue(
            (!$dllUserPartialMock->getUser(
                $oUserInfo1->userId,
                $oUserInfo1Get,
            ) &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_UNKNOWN_USER_ID),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_UNKNOWN_USER_ID),
        );
    }

    public function testUpdateUserEmailBySsoId(): void
    {
        $dllUserPartialMock = $this->createPartialMock(OA_Dll_User::class, ['checkPermissions']);

        $dllUserPartialMock->expects($this->exactly(4))->method('checkPermissions')->willReturn(true);

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'sso1-' . time();
        $doUsers->sso_user_id = 1;
        $this->assertTrue((bool) $userId = DataGenerator::generateOne($doUsers));

        $this->assertFalse((bool) $dllUserPartialMock->updateUserEmailBySsoId(1001, 'email@example.com'));

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->user_id = $userId;
        $doUsers->sso_user_id = 1001;
        $doUsers->update();

        $this->assertTrue(
            (bool) $dllUserPartialMock->updateUserEmailBySsoId(1001, 'email@example.com'),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Test errors
        $this->assertTrue(
            (!$dllUserPartialMock->updateSsoUserId(0, 'email@example.com') &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_WRONG_PARAMS),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_WRONG_PARAMS),
        );

        $this->assertTrue(
            (!$dllUserPartialMock->updateSsoUserId(1, '') &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_WRONG_PARAMS),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_WRONG_PARAMS),
        );
    }

    public function testUpdateSsoUserId(): void
    {
        $dllUserPartialMock = $this->createPartialMock(OA_Dll_User::class, ['checkPermissions']);

        $dllUserPartialMock->expects($this->exactly(4))->method('checkPermissions')->willReturn(true);

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'sso1-' . time();
        $doUsers->sso_user_id = 0;
        $this->assertTrue((bool) $userId = DataGenerator::generateOne($doUsers));

        $this->assertFalse((bool) $dllUserPartialMock->updateSsoUserId(1001, 1002));

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->user_id = $userId;
        $doUsers->sso_user_id = 1001;
        $doUsers->update();

        $this->assertTrue(
            (bool) $dllUserPartialMock->updateSsoUserId(1001, 1002),
            (string) $dllUserPartialMock->getLastError(),
        );

        // Test errors
        $this->assertTrue(
            (!$dllUserPartialMock->updateSsoUserId(0, 1) &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_WRONG_PARAMS),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_WRONG_PARAMS),
        );

        $this->assertTrue(
            (!$dllUserPartialMock->updateSsoUserId(1, 0) &&
                          $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_WRONG_PARAMS),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_WRONG_PARAMS),
        );
    }

    public function testLinkUser(): void
    {
        $dllUserPartialMock = $this->createPartialMock(OA_Dll_User::class, ['checkPermissions']);
        $dllUserPartialMock->method('checkPermissions')->willReturn(true);

        // create user
        $userId = DataGenerator::generateOne('users');

        // Invalid advertiser account
        $this->assertTrue(
            (!$dllUserPartialMock->linkUserToAdvertiserAccount($userId, 9999) &&
            $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_UNKNOWN_ACC_ID),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_UNKNOWN_ACC_ID),
        );

        // Create advertiser
        $advertiserId = DataGenerator::generateOne('clients');
        $doAdvertiser = OA_Dal::staticGetDO('clients', $advertiserId);
        $advertiserAccountId = $doAdvertiser->account_id;
        $aAdvertiserPermissions = [OA_PERM_SUPER_ACCOUNT, OA_PERM_BANNER_EDIT,
            OA_PERM_BANNER_DEACTIVATE, OA_PERM_BANNER_ACTIVATE, OA_PERM_USER_LOG_ACCESS];

        // Invalid user
        $this->assertTrue(
            (!$dllUserPartialMock->linkUserToAdvertiserAccount(9999, $advertiserAccountId) &&
            $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_UNKNOWN_USER_ID),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_UNKNOWN_USER_ID),
        );

        // linkUserToAdvertiserAccount
        $this->assertTrue((bool) $dllUserPartialMock->linkUserToAdvertiserAccount(
            $userId,
            $advertiserAccountId,
            $aAdvertiserPermissions,
        ));

        // Check the link was made
        $this->assertLink($userId, $advertiserAccountId);

        // Check the correct permissions were added
        $this->assertPermissions($userId, $advertiserAccountId, $aAdvertiserPermissions);

        // Re-link should not give an error
        $this->assertTrue((bool) $dllUserPartialMock->linkUserToAdvertiserAccount(
            $userId,
            $advertiserAccountId,
            $aAdvertiserPermissions,
        ));

        // linkUserToTraffickerAccount
        $websiteId = DataGenerator::generateOne('affiliates');
        $doWebsite = OA_Dal::staticGetDO('affiliates', $websiteId);
        $traffickerAccountId = $doWebsite->account_id;
        $aTraffickerPermissions = [OA_PERM_SUPER_ACCOUNT, OA_PERM_ZONE_EDIT,
            OA_PERM_ZONE_ADD, OA_PERM_ZONE_DELETE, OA_PERM_ZONE_LINK,
            OA_PERM_ZONE_INVOCATION, OA_PERM_USER_LOG_ACCESS];
        $this->assertTrue((bool) $dllUserPartialMock->linkUserToTraffickerAccount(
            $userId,
            $traffickerAccountId,
            $aTraffickerPermissions,
        ));

        $this->assertLink($userId, $traffickerAccountId);
        $this->assertPermissions($userId, $traffickerAccountId, $aTraffickerPermissions);

        // linkUserToManagerAccount
        $agencyId = DataGenerator::generateOne('agency');
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);
        $managerAccountId = $doAgency->account_id;
        $aManagerPermissions = [OA_PERM_SUPER_ACCOUNT];
        $this->assertTrue((bool) $dllUserPartialMock->linkUserToManagerAccount(
            $userId,
            $managerAccountId,
            $aManagerPermissions,
        ));

        $this->assertLink($userId, $managerAccountId);
        $this->assertPermissions($userId, $traffickerAccountId, $aManagerPermissions);

        // Link to the wrong types of accounts
        $this->assertTrue(
            (!$dllUserPartialMock->linkUserToAdvertiserAccount($userId, $managerAccountId) &&
            $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_ACCOUNT_TYPE_MISMATCH),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_ACCOUNT_TYPE_MISMATCH),
        );

        $this->assertTrue(
            (!$dllUserPartialMock->linkUserToTraffickerAccount($userId, $advertiserAccountId) &&
            $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_ACCOUNT_TYPE_MISMATCH),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_ACCOUNT_TYPE_MISMATCH),
        );

        $this->assertTrue(
            (!$dllUserPartialMock->linkUserToManagerAccount($userId, $advertiserAccountId) &&
            $dllUserPartialMock->getLastError() == OA_Dll_User::ERROR_ACCOUNT_TYPE_MISMATCH),
            $this->_getMethodShouldReturnError(OA_Dll_User::ERROR_ACCOUNT_TYPE_MISMATCH),
        );
    }

    private function assertLink($userId, $accountId)
    {
        $doAua = OA_Dal::factoryDO('account_user_assoc');
        $doAua->account_id = $accountId;
        $doAua->user_id = $userId;

        $expectedRows = 1;
        $actualRows = $doAua->find();
        $this->assertEquals($expectedRows, $actualRows);
    }

    private function assertPermissions($userId, $accountId, $aPermissions)
    {
        foreach ($aPermissions as $permissionId) {
            $doAupa = OA_Dal::factoryDO('account_user_permission_assoc');
            $doAupa->account_id = $accountId;
            $doAupa->user_id = $userId;
            $doAupa->permission_id = $permissionId;
            $expectedRows = 1;
            $actualRows = $doAupa->find();
            $this->assertEquals($expectedRows, $actualRows);
        }
    }
}
