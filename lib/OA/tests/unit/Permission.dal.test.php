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

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/Permission.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';

Language_Loader::load();


/**
 * A class for testing DAL Permission methods
 *
 * @package    OpenXPermission
 * @subpackage TestSuite
 *
 */
class Test_OA_Permission extends UnitTestCase
{
    public function setUp()
    {
        OA_Permission::resetAccountSwitching();
    }

    public function tearDown()
    {
        OA_Permission::resetAccountSwitching();
        unset($GLOBALS['session']['user']);
        DataGenerator::cleanUp();
    }

    public function testSwitchToSystemProcessUser()
    {
        global $session;

        OA_Permission::switchToSystemProcessUser('installer');

        $oUser = $session['user'];
        $this->assertIsA($oUser, 'OA_Permission_SystemUser');
        $this->assertEqual($oUser->aUser['username'], 'installer');

        OA_Permission::switchToSystemProcessUser();
        $this->assertFalse(isset($session['user']));

        $oUser = new OA_Permission_User(OA_Dal::factoryDO('users'));
        $oUser->aUser['username'] = 'testuser';
        $session['user'] = $oUser;

        OA_Permission::switchToSystemProcessUser('installer');

        $oUser = $session['user'];
        $this->assertIsA($oUser, 'OA_Permission_SystemUser');
        $this->assertEqual($oUser->aUser['username'], 'installer');

        OA_Permission::switchToSystemProcessUser('maintenance');

        $oUser = $session['user'];
        $this->assertIsA($oUser, 'OA_Permission_SystemUser');
        $this->assertEqual($oUser->aUser['username'], 'maintenance');

        OA_Permission::switchToSystemProcessUser();

        $oUser = $session['user'];
        $this->assertIsA($oUser, 'OA_Permission_User');
        $this->assertEqual($oUser->aUser['username'], 'testuser');
    }

    public function testIsUsernameAllowed()
    {
        // Test validateUsername is called
        $this->assertFalse(OA_Permission::isUsernameAllowed('foo bar'));

        // If the names are the same then true
        $this->assertTrue(OA_Permission::isUsernameAllowed('foo', 'foo'));

        // Check users as client, affiliate, agency
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->reportlastdate = '2007-04-02 12:00:00';
        $clientId = DataGenerator::generateOne($doClients);

        $username = 'username1' . rand(1, 1000);
        $aUser = [
            'contact_name' => 'contact',
            'email_address' => 'email@example.com',
            'username' => $username,
            'password' => 'password',
        ];

        $doClient = OA_Dal::staticGetDO('clients', $clientId);
        $doClient->createUser($aUser);

        $this->assertFalse(OA_Permission::isUsernameAllowed($username, 'foo'));

        $this->assertTrue(OA_Permission::isUsernameAllowed('newname', 'foo'));
    }

    public function test_validateUsername()
    {
        $data = [
            '' => false,
            'a' => false,
            'aa' => true,
            'A0' => true,
            'A.0' => true,
            'admin' => true,
            'abc 01' => false,
            'a_b.c-1' => true,
            '1234567890123456789012345678901234567890123456789012345678901234' => true,
            '1234567890123456789012345678901234567890123456789012345678901234a' => false,
        ];

        foreach ($data as $username => $expect) {
            $this->assertEqual(OA_Permission::validateUsername($username), $expect, "Username $username is not " . var_export($expect, true));
        }
    }

    // hasAccessToObject($objectTable, $objectId, $accountId = null)
    public function testHasAccessToObject()
    {
        $userTables = [
            OA_ACCOUNT_ADVERTISER => 'clients',
            OA_ACCOUNT_TRAFFICKER => 'affiliates',
            OA_ACCOUNT_MANAGER => 'agency',
        ];

        // Test if all users have access to new objects
        foreach ($userTables as $userType => $userTable) {
            $this->assertTrue(OA_Permission::hasAccessToObject(
                'banners',
                null,
                OA_Permission::OPERATION_ALL,
                rand(1, 100),
                $userType,
            ));
        }

        // Create some record
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->acls_updated = '2007-04-05 16:18:00';
        $aData = [
            'reportlastdate' => ['2007-04-05 16:18:00'],
        ];
        $dg = new DataGenerator();
        $dg->setData('clients', $aData);
        $bannerId = $dg->generateOne($doBanners, true);

        $clientId = DataGenerator::getReferenceId('clients');
        $doClient = OA_Dal::staticGetDO('clients', $clientId);

        $agencyId = DataGenerator::getReferenceId('agency');
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId);

        // Test that admin doesn't have access anymore to all objects
        $this->assertFalse(OA_Permission::hasAccessToObject(
            'banners',
            'booId',
            OA_Permission::OPERATION_ALL,
            1,
            OA_ACCOUNT_ADMIN,
        ));

        // Test accounts have access
        $this->assertTrue(OA_Permission::hasAccessToObject(
            'banners',
            $bannerId,
            OA_Permission::OPERATION_ALL,
            $doClient->account_id,
            OA_ACCOUNT_ADVERTISER,
        ));
        $this->assertTrue(OA_Permission::hasAccessToObject(
            'banners',
            $bannerId,
            OA_Permission::OPERATION_ALL,
            $doAgency->account_id,
            OA_ACCOUNT_MANAGER,
        ));

        // Create users who don't have access
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->reportlastdate = '2007-04-05 16:18:00';
        $clientId2 = DataGenerator::generateOne($doClients);
        $agencyId2 = DataGenerator::generateOne('agency');

        $doClientId2 = OA_Dal::staticGetDO('clients', $clientId2);
        $doAgency2 = OA_Dal::staticGetDO('agency', $agencyId2);

        $this->assertFalse(OA_Permission::hasAccessToObject(
            'banners',
            $bannerId,
            $fakeId = 123,
            OA_Permission::OPERATION_ALL,
            OA_ACCOUNT_TRAFFICKER,
        ));
        $this->assertFalse(OA_Permission::hasAccessToObject(
            'banners',
            $bannerId,
            $doClientId2->account_id,
            OA_Permission::OPERATION_ALL,
            OA_ACCOUNT_ADVERTISER,
        ));
        $this->assertFalse(OA_Permission::hasAccessToObject(
            'banners',
            $bannerId,
            $doAgency2->account_id,
            OA_Permission::OPERATION_ALL,
            OA_ACCOUNT_MANAGER,
        ));
    }

    public function testAttemptToSwitchForAccessAccountTypes()
    {
        $aAgencyA = $this->_createAgencyWithBanner();
        $aAgencyB = $this->_createAgencyWithBanner();

        // A manager of agency B, also linked to an advertiser of agency A
        $this->_loginAs([$aAgencyB['managerAccountId'], $aAgencyA['advertiserAccountId']], $aAgencyB['managerAccountId']);

        $this->assertFalse(OA_Permission::attemptToSwitchForAccess(
            'banners',
            $aAgencyA['bannerId'],
            OA_Permission::OPERATION_ALL,
            [OA_ACCOUNT_MANAGER],
        ));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyB['managerAccountId']);

        // The account types required by enforceAccount() are used by default
        OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
        $this->assertFalse(OA_Permission::attemptToSwitchForAccess('banners', $aAgencyA['bannerId']));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyB['managerAccountId']);

        // The advertiser account is a valid target when allowed
        $this->assertTrue(OA_Permission::attemptToSwitchForAccess(
            'banners',
            $aAgencyA['bannerId'],
            OA_Permission::OPERATION_ALL,
            [OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER],
        ));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyA['advertiserAccountId']);
    }

    public function testAttemptToSwitchForAccessOnlyOnce()
    {
        $aAgencyA = $this->_createAgencyWithBanner();
        $aAgencyB = $this->_createAgencyWithBanner();

        // A manager of agency B, also linked to an advertiser of agency A
        $this->_loginAs([$aAgencyB['managerAccountId'], $aAgencyA['advertiserAccountId']], $aAgencyB['managerAccountId']);

        $this->assertTrue(OA_Permission::attemptToSwitchForAccess('banners', $aAgencyA['bannerId']));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyA['advertiserAccountId']);

        // No further switches are allowed during the same request
        $this->assertFalse(OA_Permission::attemptToSwitchForAccess('campaigns', $aAgencyB['campaignId']));
        $this->assertFalse(OA_Permission::attemptToSwitchToAccount(OA_ACCOUNT_MANAGER));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyA['advertiserAccountId']);
    }

    public function testAttemptToSwitchForAccessAfterAccessCheck()
    {
        $aAgencyA = $this->_createAgencyWithBanner();
        $aAgencyB = $this->_createAgencyWithBanner();

        // A manager of agency B, also linked to an advertiser of agency A
        $this->_loginAs([$aAgencyB['managerAccountId'], $aAgencyA['advertiserAccountId']], $aAgencyB['managerAccountId']);

        // The first access check doesn't need to switch
        OA_Permission::enforceAccessToObject('banners', $aAgencyB['bannerId']);

        // No switches are allowed afterwards
        $this->assertFalse(OA_Permission::attemptToSwitchForAccess(
            'campaigns',
            $aAgencyA['campaignId'],
            OA_Permission::OPERATION_ALL,
            [OA_ACCOUNT_MANAGER, OA_ACCOUNT_ADVERTISER],
        ));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyB['managerAccountId']);
    }

    public function testAttemptToSwitchForAccessBetweenManagers()
    {
        $aAgencyA = $this->_createAgencyWithBanner();
        $aAgencyB = $this->_createAgencyWithBanner();

        // A user linked to both managers
        $this->_loginAs([$aAgencyB['managerAccountId'], $aAgencyA['managerAccountId']], $aAgencyB['managerAccountId']);

        OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER);
        $this->assertTrue(OA_Permission::attemptToSwitchForAccess('banners', $aAgencyA['bannerId']));
        $this->assertEqual(OA_Permission::getAccountId(), $aAgencyA['managerAccountId']);
    }

    private function _createAgencyWithBanner()
    {
        $agencyId = DataGenerator::generateOne('agency');

        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $doClients->reportlastdate = '2007-04-05 16:18:00';
        $clientId = DataGenerator::generateOne($doClients);

        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $clientId;
        $campaignId = DataGenerator::generateOne($doCampaigns);

        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->acls_updated = '2007-04-05 16:18:00';
        $bannerId = DataGenerator::generateOne($doBanners);

        return [
            'managerAccountId' => OA_Dal::staticGetDO('agency', $agencyId)->account_id,
            'advertiserAccountId' => OA_Dal::staticGetDO('clients', $clientId)->account_id,
            'campaignId' => $campaignId,
            'bannerId' => $bannerId,
        ];
    }

    private function _loginAs(array $aAccountIds, $currentAccountId)
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'permission-test';
        $doUsers->default_account_id = $currentAccountId;
        $userId = DataGenerator::generateOne($doUsers);

        foreach ($aAccountIds as $accountId) {
            $doAccountUserAssoc = OA_Dal::factoryDO('account_user_assoc');
            $doAccountUserAssoc->account_id = $accountId;
            $doAccountUserAssoc->user_id = $userId;
            $doAccountUserAssoc->insert();
        }

        $oUser = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        // Without an admin account in the test database, any linked user would be seen as admin
        $oUser->aUser['is_admin'] = false;
        $oUser->loadAccountData($currentAccountId);
        $GLOBALS['session']['user'] = $oUser;
    }
}
