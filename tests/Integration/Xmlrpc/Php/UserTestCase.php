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

namespace RV\Tests\Integration\Xmlrpc\Php;

use DataGenerator;
use OA_Dal;
use OA_Dll_AgencyInfo;
use OA_Dll_UserInfo;

/**
 * The tests of the User webservice API
 */
abstract class UserTestCase extends ApiTestCase
{
    private int $newAgencyId;

    private int $accountId;

    private int $users = 0;

    protected function createDefaultManager(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $oAgency = new OA_Dll_AgencyInfo();
        $oAgency->agencyName = 'test agency';
        $oAgency->password = 'password';
        $agencyId = $this->oApi->addAgency($oAgency);

        $this->assertNotEmpty($agencyId);

        $oAgency = $this->oApi->getAgency($agencyId);

        $this->assertNotEmpty($oAgency->accountId);

        $this->newAgencyId = $oAgency->agencyId;
        $this->accountId = $oAgency->accountId;
    }

    protected function tearDown(): void
    {
        $this->assertTrue($this->oApi->deleteAgency($this->newAgencyId));
    }

    public function testAddModifyGetDelete(): void
    {
        $oUser = $this->createUserInfo();
        $userId = $this->oApi->addUser($oUser);
        $this->assertNotEmpty($userId);

        $oUser = new OA_Dll_UserInfo();
        $oUser->userId = $userId;
        $oUser->emailAddress = 'modified@example.com';

        $this->assertTrue($this->oApi->modifyUser($oUser));

        $oUser = $this->oApi->getUser($userId);
        $this->assertInstanceOf(OA_Dll_UserInfo::class, $oUser);
        $this->assertEquals('modified@example.com', $oUser->emailAddress);

        $this->assertTrue($this->oApi->deleteUser($userId));
    }

    public function testGetUserListByAccountId(): void
    {
        $aUsers = [];
        for ($i = 0; $i < 3; $i++) {
            $aUsers[$i] = $this->createUserInfo();
            $aUsers[$i]->userId = $this->oApi->addUser($aUsers[$i]);
            $this->assertNotEmpty($aUsers[$i]->userId);
            $aUsers[$i]->password = null;
        }

        $aUserList = $this->oApi->getUserListByAccountId($this->accountId);
        $this->assertCount(count($aUsers), $aUserList);

        $sortByUserId = fn ($a, $b): int => $a->userId <=> $b->userId;
        uasort($aUsers, $sortByUserId);
        uasort($aUserList, $sortByUserId);

        $this->assertEquals($aUsers, $aUserList);

        foreach ($aUsers as $oUser) {
            $this->assertTrue($this->oApi->deleteUser($oUser->userId));
        }
    }

    public function testUpdateSsoUser(): void
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'sso1-' . time();
        $doUsers->email = 'email@example' . time() . '.com';
        $doUsers->sso_user_id = 123;
        $email = 'email@example.com';
        $userId = DataGenerator::generateOne($doUsers);
        $this->assertNotEmpty($userId);

        $this->assertApiFault(fn () => $this->oApi->updateSsoUserId(1001, 1002), 'Unknown ssoUserId');
        $this->assertApiFault(fn () => $this->oApi->updateUserEmailBySsoId(1001, $email), 'Unknown ssoUserId');

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->user_id = $userId;
        $doUsers->sso_user_id = 1001;
        $doUsers->update();

        $this->assertTrue($this->oApi->updateSsoUserId(1001, 1002));
        $this->assertTrue($this->oApi->updateUserEmailBySsoId(1002, $email));
    }

    public function testModifyWithSameUsername(): void
    {
        $oUser = $this->createUserInfo();
        $oUser->userId = $this->oApi->addUser($oUser);
        $this->assertNotEmpty($oUser->userId);

        $oUser->contactName = 'modified';
        $this->assertTrue($this->oApi->modifyUser($oUser));
    }

    private function createUserInfo(): OA_Dll_UserInfo
    {
        $i = ++$this->users;

        $oUser = new OA_Dll_UserInfo();
        $oUser->contactName = 'test user ' . $i;
        $oUser->emailAddress = 'test' . $i . '@example.com';
        $oUser->username = 'foo_' . md5(uniqid('', true));
        $oUser->password = uniqid('', true);
        $oUser->defaultAccountId = $this->accountId;
        $oUser->active = 1;

        return $oUser;
    }
}
