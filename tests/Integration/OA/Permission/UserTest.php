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

namespace RV\Tests\Integration\OA\Permission;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataGenerator;
use OA_Dal;
use TestErrorHandler;
use PEAR;
use OA_Permission_User;
use OA_Dal_ApplicationVariables;

require_once MAX_PATH . '/lib/OA/Permission/User.php';
require_once MAX_PATH . '/lib/OA/Permission/tests/util/TestErrorHandler.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the OA_Permission_User
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('dal')]
class UserTest extends TestCase
{
    public $agencyId;
    public $accountId;
    public $userId;

    protected function setUp(): void
    {
        $this->_prepareTestData();
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * Method to prepare user connected to manager account
     *
     */
    public function _prepareTestData()
    {
        $doAgency = OA_Dal::factoryDO('agency');
        $this->agencyId = DataGenerator::generateOne($doAgency);
        $doAgency = OA_Dal::staticGetDO('agency', $this->agencyId);
        $this->accountId = $doAgency->account_id;
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->default_account_id = $this->accountId;
        $doUsers->username = 'user1';
        $this->userId = DataGenerator::generateOne($doUsers);
    }

    /**
     * A method to test the class constructor.
     */
    public function testOA_Task_Runner(): void
    {
        // Test constructor for user with non-existing account
        // Set the error handling class' handleErrors() method as
        // the error handler for PHP for this test.
        $oTestErrorHandler = new TestErrorHandler();
        PEAR::pushErrorHandling(PEAR_ERROR_CALLBACK, $oTestErrorHandler->handleErrors(...));

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->default_account_id = -1;
        $oPermUser = new OA_Permission_User($doUsers);

        $this->assertEquals(1, count($oTestErrorHandler->aErrors));
        $this->assertEquals(
            'Could not find the specified account',
            $oTestErrorHandler->aErrors[0]->message,
        );
        $oTestErrorHandler->reset();
        // Unset the error handler
        PEAR::popErrorHandling();

        // Test for user with existing account
        $doUsers = OA_Dal::staticGetDO('users', $this->userId);
        $oPermUser = new OA_Permission_User($doUsers);

        $this->assertTrue(is_object($oPermUser));
        $this->assertTrue(is_a($oPermUser, 'OA_Permission_User'));
    }

    /**
     * A method to test loadAccountData method
     */
    public function testLoadAccountData(): void
    {
        $doUsers = OA_Dal::staticGetDO('users', $this->userId);
        $oPermUser = new OA_Permission_User($doUsers);

        // Test non existing account

        // Set the error handling class' handleErrors() method as
        // the error handler for PHP for this test.
        $oTestErrorHandler = new TestErrorHandler();
        PEAR::pushErrorHandling(PEAR_ERROR_CALLBACK, $oTestErrorHandler->handleErrors(...));

        $oPermUser->loadAccountData(-1);

        $this->assertEquals(1, count($oTestErrorHandler->aErrors));
        $this->assertEquals(
            'Could not find the specified account',
            $oTestErrorHandler->aErrors[0]->message,
        );
        // Unset the error handler
        PEAR::popErrorHandling();

        // Test manager account
        $oPermUser->loadAccountData($this->accountId);
        $this->assertEquals($oPermUser->aAccount["account_id"], $this->accountId);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $oPermUser->aAccount["account_type"]);
    }

    /**
     * A method to test that a website account without an agency, e.g. one added
     * through the API before 6.1.2, gets an agency ID that matches no agency,
     * rather than the empty one that means no restriction
     */
    public function testLoadAccountDataWithoutAgency(): void
    {
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $this->agencyId;
        $affiliateId = DataGenerator::generateOne($doAffiliates);

        $doAffiliates = OA_Dal::staticGetDO('affiliates', $affiliateId);
        $doAffiliates->agencyid = 0;
        $doAffiliates->update();

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'user4';
        $doUsers->default_account_id = $doAffiliates->account_id;
        DataGenerator::generateOne($doUsers);

        $oTestErrorHandler = new TestErrorHandler();
        PEAR::pushErrorHandling(PEAR_ERROR_CALLBACK, $oTestErrorHandler->handleErrors(...));

        $oPermUser = new OA_Permission_User($doUsers);

        PEAR::popErrorHandling();

        $this->assertCount(1, $oTestErrorHandler->aErrors);
        $this->assertEquals('No manager associated with the account', $oTestErrorHandler->aErrors[0]->message);
        $this->assertEquals(OA_ACCOUNT_TRAFFICKER, $oPermUser->aAccount['account_type']);
        $this->assertSame(-1, $oPermUser->aAccount['agency_id']);
    }

    /**
     * A method to test _clearAccountData method
     */
    public function test_clearAccountData(): void
    {
        $doUsers = OA_Dal::staticGetDO('users', $this->userId);
        $oPermUser = new OA_Permission_User($doUsers);

        // Test if all values in aAccount array are empty after clearing
        $oPermUser->_clearAccountData();
        foreach ($oPermUser->aAccount as $value) {
            $this->assertTrue(empty($value));
        }
    }

    /**
     * A method to test _getEntityId method
     */
    public function test_getEntityId(): void
    {
        $doUsers = OA_Dal::staticGetDO('users', $this->userId);
        $oPermUser = new OA_Permission_User($doUsers);

        // Test if agency Id is returned
        $result = $oPermUser->_getEntityId();
        $this->assertEquals($this->agencyId, $result);

        // Test non existing account
        $oPermUser->aAccount['account_id'] = -1;
        $this->assertFalse((bool) $oPermUser->_getEntityId());
    }

    /**
     * A method to test _getAgencyId method
     */
    public function test_getAgencyId(): void
    {
        // Get Agency it for advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $this->agencyId;
        $clientId = DataGenerator::generateOne($doClients);

        $doClients = OA_Dal::staticGetDO('clients', $clientId);
        $accountId = $doClients->account_id;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'user2';
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        $oPermUser = new OA_Permission_User($doUsers);

        $this->assertEquals($oPermUser->_getAgencyId(), $this->agencyId);
    }

    /**
     * A method to test _isAdmin method
     */
    public function test_isAdmin(): void
    {
        $doUsers = OA_Dal::staticGetDO('users', $this->userId);
        $oPermUser = new OA_Permission_User($doUsers);

        // Tests non admin user
        $this->assertFalse((bool) $oPermUser->_isAdmin());

        // Make this user admin now
        OA_Dal_ApplicationVariables::set('admin_account_id', $this->accountId);
        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = $this->accountId;
        $doAUA->user_id = $this->userId;
        DataGenerator::generateOne($doAUA);
        $this->assertTrue((bool) $oPermUser->_isAdmin());
    }
    /**
     * A method to test _getEntityDO method
     */
    public function test_getEntityDO(): void
    {
        // Tests manager account
        $doUsers = OA_Dal::staticGetDO('users', $this->userId);
        $oPermUser = new OA_Permission_User($doUsers);

        $result = $oPermUser->_getEntityDO();
        $this->assertTrue(is_a($result, 'DataObjects_Agency'));

        // Tests advertiser account
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $this->agencyId;
        $clientId = DataGenerator::generateOne($doClients);

        $doClients = OA_Dal::staticGetDO('clients', $clientId);
        $accountId = $doClients->account_id;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'user2';
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        $oPermUser = new OA_Permission_User($doUsers);
        $result = $oPermUser->_getEntityDO();
        $this->assertTrue(is_a($result, 'DataObjects_Clients'));

        // Test trafficer account
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $this->agencyId;
        $affiliateId = DataGenerator::generateOne($doAffiliates);

        $doAffiliates = OA_Dal::staticGetDO('affiliates', $affiliateId);
        $accountId = $doAffiliates->account_id;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'user3';
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        $oPermUser = new OA_Permission_User($doUsers);
        $result = $oPermUser->_getEntityDO();
        $this->assertTrue(is_a($result, 'DataObjects_Affiliates'));

        // Tests when no account data
        $oPermUser->_clearAccountData();
        $result = $oPermUser->_getEntityDO();
        $this->assertNull($result);
    }
}
