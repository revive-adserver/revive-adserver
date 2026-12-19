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

namespace RV\Tests\Integration\Max\Dal\DataObjects;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\DalTestCase;
use OA_Dal;
use OA_Dal_ApplicationVariables;
use OA_Permission_User;
use DataGenerator;
use MAX;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/Preferences.php';
define('OA_TEST_AUDIT_USERNAME', 'username');
/**
 * A class for testing DataObject Auditing methods
 *
 * @package    MaxDal
 * @subpackage TestSuite
 *
 */
#[Group('dal')]
class DB_DataObjectAuditTest extends DalTestCase
{
    public $doAudit;

    protected function setUp(): void
    {
        $this->_setUpUser();

        // Users, preferences, advertisers and websites are audited under the
        // admin account, which inserting an admin account stores in the
        // admin_account_id application variable: only testAuditAccounts()
        // inserts one, and the other tests don't need it to exist
        OA_Dal_ApplicationVariables::set('admin_account_id', 1000);

        $GLOBALS['_MAX']['CONF']['audit']['enabled'] = true;
        $GLOBALS['dataGeneratorDontOptimize'] = true;
    }

    protected function tearDown(): void
    {
        OA_Dal_ApplicationVariables::delete('admin_account_id');
        unset($GLOBALS['dataGeneratorDontOptimize']);
    }

    public function _setUpUser()
    {
        $doUser = OA_Dal::factoryDO('users');
        $doUser->username = OA_TEST_AUDIT_USERNAME;
        $GLOBALS['session']['user'] = new OA_Permission_User($doUser);
    }

    public function _fetchAuditRecord($context, $actionid)
    {
        $doAudit = OA_Dal::factoryDO('audit');
        $doAudit->context = $context;
        $doAudit->actionid = $actionid;
        $doAudit->orderBy('auditid');
        $n = $doAudit->find();
        $result = $doAudit->fetch();
        $this->assertEquals($doAudit->context, $context);
        $this->assertEquals($doAudit->actionid, $actionid);
        if ($n > 1) {
            $aAudit[1] = clone ($doAudit);
            for ($i = 2;$i <= $n;$i++) {
                $result = $doAudit->fetch();
                $this->assertEquals($doAudit->context, $context);
                $this->assertEquals($doAudit->actionid, $actionid);
                $aAudit[$i] = clone ($doAudit);
            }
            return $aAudit;
        }
        return $doAudit;
    }

    public function _fetchAuditArrayAll()
    {
        $aResult = [];
        $this->doAudit = OA_Dal::factoryDO('audit');
        $aRows = $this->doAudit->getAll('', true);
        foreach ($aRows as $k => $aRow) {
            $idx = $aRow['auditid'];
            $aResult[$idx] = $aRow;
            $aResult[$idx]['array'] = unserialize($aRow['details']);
        }
        return $aResult;
    }

    public function testAuditAccounts(): void
    {
        $doAccounts = OA_Dal::factoryDO($context = 'accounts');
        $doAccounts->account_name = 'System Administrator';
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $accountId = DataGenerator::generateOne($doAccounts);

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $accountId);
        $this->assertEquals($aAudit['key_desc'], $doAccounts->account_name);
        $this->assertEquals($aAudit['account_id'], $accountId);

        $doAccounts = OA_Dal::staticGetDO('accounts', $accountId);
        $doAccounts->account_name = 'System Administrator Changed';
        $doAccounts->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['account_name']['is'], $doAccounts->account_name);
        $this->assertEquals('System Administrator', $aAudit['account_name']['was']);

        $doAccounts->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['account_id'], $accountId);

        DataGenerator::cleanUp(['accounts', 'audit']);
    }

    public function testAuditUsers(): void
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->contact_name = 'Test User';
        $doUsers->email_address = 'test.user@openads.org';
        $doUsers->username = 'admin';
        $doUsers->password = md5('password');
        $doUsers->default_account_id = 1;
        $userId = DataGenerator::generateOne($doUsers);
        $context = 'users';

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $userId);
        $this->assertEquals($aAudit['key_desc'], $doUsers->username);
        $this->assertEquals($aAudit['user_id'], $userId);
        $this->assertEquals($aAudit['contact_name'], $doUsers->contact_name);
        $this->assertEquals($aAudit['username'], $doUsers->username);
        $this->assertEquals('******', $aAudit['password']);
        $this->assertEquals($aAudit['default_account_id'], $doUsers->default_account_id);
        $this->assertEquals($aAudit['email_address'], $doUsers->email_address);

        $doUsers = OA_Dal::staticGetDO('users', $userId);
        $doUsers->contact_name = 'Test User Changed';
        $doUsers->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['contact_name']['is'], $doUsers->contact_name);
        $this->assertEquals('Test User', $aAudit['contact_name']['was']);

        $doUsers->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['user_id'], $doUsers->user_id);

        DataGenerator::cleanUp(['accounts', 'users', 'audit']);
    }

    public function testAuditPreferences(): void
    {
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'Test Preference';
        $preferenceId = DataGenerator::generateOne($doPreferences);
        $context = 'preferences';

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $preferenceId);
        $this->assertEquals($aAudit['key_desc'], $doPreferences->preference_name);
        $this->assertEquals($aAudit['preference_id'], $preferenceId);
        $this->assertEquals($aAudit['preference_name'], $doPreferences->preference_name);

        $doPreferences = OA_Dal::staticGetDO('preferences', $preferenceId);
        $doPreferences->preference_name = 'Test Preference Changed';
        $doPreferences->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['preference_name']['is'], $doPreferences->preference_name);
        $this->assertEquals('Test Preference', $aAudit['preference_name']['was']);

        $doPreferences->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['preference_id'], $preferenceId);

        DataGenerator::cleanUp(['accounts', 'users', 'audit']);
    }

    public function testAuditAccountPreferenceAssoc(): void
    {
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $this->generateAccountId();
        $doAccount_Preference_Assoc->preference_id = 1;
        $doAccount_Preference_Assoc->value = 'foo1';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $context = 'account_preference_assoc';
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals(0, $oAudit->contextid);  // there is no unique id
        $this->assertEquals('Account #1 -> Preference #1', $aAudit['key_desc']);
        $this->assertEquals($aAudit['account_id'], $doAccount_Preference_Assoc->account_id);
        $this->assertEquals($aAudit['preference_id'], $doAccount_Preference_Assoc->preference_id);
        $this->assertEquals($aAudit['value'], $doAccount_Preference_Assoc->value);

        // generate a few more to ensure that the correct update is audited
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = 1;
        $doAccount_Preference_Assoc->preference_id = 2;
        $doAccount_Preference_Assoc->value = 'foo2';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = 1;
        $doAccount_Preference_Assoc->preference_id = 3;
        $doAccount_Preference_Assoc->value = 'foo3';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = 1;
        $doAccount_Preference_Assoc->preference_id = 4;
        $doAccount_Preference_Assoc->value = 'foo4';
        DataGenerator::generateOne($doAccount_Preference_Assoc);


        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = 1;
        $doAccount_Preference_Assoc->preference_id = 1;
        $doAccount_Preference_Assoc->find(true);
        $doAccount_Preference_Assoc->value = 'bar';
        $doAccount_Preference_Assoc->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['value']['is'], $doAccount_Preference_Assoc->value);
        $this->assertEquals('foo1', $aAudit['value']['was']);

        $doAccount_Preference_Assoc->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        //$this->assertEqual($aAudit['preference_id'],$preferenceId);

        DataGenerator::cleanUp(['accounts', 'account_preference_assoc', 'audit']);
    }

    public function testAuditAccountUserPermissionAssoc(): void
    {
        $doAccount_User_Perm_Assoc = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAccount_User_Perm_Assoc->account_id = $this->generateAccountId();
        $doAccount_User_Perm_Assoc->user_id = 2;
        $doAccount_User_Perm_Assoc->permission_id = 3;
        $doAccount_User_Perm_Assoc->is_allowed = 1;
        DataGenerator::generateOne($doAccount_User_Perm_Assoc);
        $context = 'account_user_permission_assoc';

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals(0, $oAudit->contextid);  // there is no unique id
        $this->assertEquals('Account #1 -> User #2 -> Permission #3', $aAudit['key_desc']);
        $this->assertEquals($aAudit['account_id'], $doAccount_User_Perm_Assoc->account_id);
        $this->assertEquals($aAudit['user_id'], $doAccount_User_Perm_Assoc->user_id);
        $this->assertEquals($aAudit['permission_id'], $doAccount_User_Perm_Assoc->permission_id);
        $this->assertEquals('true', $aAudit['is_allowed']);

        // generate a few more to ensure that the correct update is audited
        $doAccount_User_Perm_Assoc = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAccount_User_Perm_Assoc->account_id = 1;
        $doAccount_User_Perm_Assoc->user_id = 1;
        $doAccount_User_Perm_Assoc->permission_id = 3;
        $doAccount_User_Perm_Assoc->is_allowed = 1;
        DataGenerator::generateOne($doAccount_User_Perm_Assoc);

        $doAccount_User_Perm_Assoc = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAccount_User_Perm_Assoc->account_id = 1;
        $doAccount_User_Perm_Assoc->user_id = 3;
        $doAccount_User_Perm_Assoc->permission_id = 3;
        $doAccount_User_Perm_Assoc->is_allowed = 1;
        DataGenerator::generateOne($doAccount_User_Perm_Assoc);

        $doAccount_User_Perm_Assoc = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAccount_User_Perm_Assoc->account_id = 1;
        $doAccount_User_Perm_Assoc->user_id = 4;
        $doAccount_User_Perm_Assoc->permission_id = 3;
        $doAccount_User_Perm_Assoc->is_allowed = 1;
        DataGenerator::generateOne($doAccount_User_Perm_Assoc);

        $doAccount_User_Perm_Assoc = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAccount_User_Perm_Assoc->account_id = 1;
        $doAccount_User_Perm_Assoc->user_id = 2;
        $doAccount_User_Perm_Assoc->permission_id = 3;
        $doAccount_User_Perm_Assoc->find(true);
        $doAccount_User_Perm_Assoc->is_allowed = 0;
        $doAccount_User_Perm_Assoc->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals('false', $aAudit['is_allowed']['is']);
        $this->assertEquals('true', $aAudit['is_allowed']['was']);

        $doAccount_User_Perm_Assoc->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals('Account #1 -> User #2 -> Permission #3', $aAudit['key_desc']);
        $this->assertEquals($aAudit['account_id'], $doAccount_User_Perm_Assoc->account_id);
        $this->assertEquals($aAudit['user_id'], $doAccount_User_Perm_Assoc->user_id);

        DataGenerator::cleanUp(['accounts', 'account_user_permission_assoc', 'audit']);
    }

    public function testAuditAccountUserAssoc(): void
    {
        $doAccount_User_Perm_Assoc = OA_Dal::factoryDO('account_user_permission_assoc');
        $doAccount_User_Perm_Assoc->account_id = $this->generateAccountId();
        $doAccount_User_Perm_Assoc->user_id = 2;
        $doAccount_User_Perm_Assoc->permission_id = 3;
        $doAccount_User_Perm_Assoc->is_allowed = 1;
        DataGenerator::generateOne($doAccount_User_Perm_Assoc);

        $doAccount_User_Assoc = OA_Dal::factoryDO('account_user_assoc');
        $doAccount_User_Assoc->account_id = 1;
        $doAccount_User_Assoc->user_id = 2;
        DataGenerator::generateOne($doAccount_User_Assoc);
        $context = 'account_user_assoc';

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals(0, $oAudit->contextid);  // there is no unique id
        $this->assertEquals('Account #1 -> User #2', $aAudit['key_desc']);
        $this->assertEquals($aAudit['account_id'], $doAccount_User_Assoc->account_id);
        $this->assertEquals($aAudit['user_id'], $doAccount_User_Assoc->user_id);

        $doAccount_User_Assoc = OA_Dal::factoryDO('account_user_assoc');
        $doAccount_User_Assoc->account_id = 1;
        $doAccount_User_Assoc->user_id = 2;

        // ARE THEY EVER UPDATED?  ONLY INSERTED/DELETED?

        $doAccount_User_Assoc->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals('Account #1 -> User #2', $aAudit['key_desc']);
        $this->assertEquals($aAudit['account_id'], $doAccount_User_Assoc->account_id);
        $this->assertEquals($aAudit['user_id'], $doAccount_User_Assoc->user_id);

        DataGenerator::cleanUp(['accounts', 'audit']);
    }

    public function testAuditZone(): void
    {
        $doZone = OA_Dal::factoryDO('zones');
        $context = 'zones';

        $doZone->affiliateid = DataGenerator::generateOne('affiliates', true);
        $doZone->zonename = 'Zone A';
        $zoneId = DataGenerator::generateOne($doZone, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $zoneId);
        $this->assertEquals($aAudit['key_desc'], $doZone->zonename);
        $this->assertEquals($aAudit['zoneid'], $zoneId);
        $this->assertEquals($aAudit['zonename'], $doZone->zonename);
        $this->assertEquals($aAudit['affiliateid'], $doZone->affiliateid);

        $doZone = OA_Dal::staticGetDO('zones', $zoneId);
        $doZone->zonename = 'Zone B';
        $doZone->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['zonename']['is'], $doZone->zonename);
        $this->assertEquals('Zone A', $aAudit['zonename']['was']);

        $doZone->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['zoneid'], $zoneId);

        DataGenerator::cleanUp(['accounts', 'zones', 'audit']);
    }

    public function testAuditChannel(): void
    {
        $context = 'channel';

        $doChannel = OA_Dal::factoryDO('channel');
        $doChannel->name = 'Channel A';
        $channelId = DataGenerator::generateOne($doChannel, true);

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);

        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $channelId);
        $this->assertEquals($aAudit['key_desc'], $doChannel->name);
        $this->assertEquals($aAudit['channelid'], $channelId);
        $this->assertEquals($aAudit['name'], $doChannel->name);
        $this->assertEquals(1, $aAudit['agencyid']);
        $this->assertEquals(1, $aAudit['affiliateid']);

        $doChannel = OA_Dal::staticGetDO('channel', $channelId);
        $doChannel->name = 'Channel B';
        $doChannel->update();

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);

        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['name']['is'], $doChannel->name);
        $this->assertEquals('Channel A', $aAudit['name']['was']);

        $doChannel->delete();

        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);

        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['channelid'], $channelId);

        DataGenerator::cleanUp(['accounts', 'affiliates', 'channel', 'audit']);
    }

    public function testAuditClient(): void
    {
        $doClients = OA_Dal::factoryDO($context = 'clients');

        $doClients->clientname = 'Client A';
        $clientId = DataGenerator::generateOne($doClients, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $clientId);
        $this->assertEquals($aAudit['key_desc'], $doClients->clientname);
        $this->assertEquals($aAudit['clientid'], $clientId);
        $this->assertEquals($aAudit['clientname'], $doClients->clientname);

        $doClients = OA_Dal::staticGetDO('clients', $clientId);
        $doClients->clientname = 'Client B';
        $doClients->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['clientname']['is'], $doClients->clientname);
        $this->assertEquals('Client A', $aAudit['clientname']['was']);

        $doClients->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['clientid'], $clientId);

        DataGenerator::cleanUp(['accounts', 'clients', 'audit']);
    }

    public function testAuditAffiliate(): void
    {
        $doAffiliate = OA_Dal::factoryDO($context = 'affiliates');

        $doAffiliate->name = 'Client A';
        $affiliateId = DataGenerator::generateOne($doAffiliate, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $affiliateId);
        $this->assertEquals($aAudit['key_desc'], $doAffiliate->name);
        $this->assertEquals($aAudit['affiliateid'], $affiliateId);
        $this->assertEquals($aAudit['name'], $doAffiliate->name);

        $doAffiliate = OA_Dal::staticGetDO('affiliates', $affiliateId);
        $doAffiliate->name = 'Client B';
        $doAffiliate->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['name']['is'], $doAffiliate->name);
        $this->assertEquals('Client A', $aAudit['name']['was']);

        $doAffiliate->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['affiliateid'], $affiliateId);

        DataGenerator::cleanUp(['accounts', 'affiliates', 'audit']);
    }

    public function testAuditAffiliateExtra(): void
    {
        $doAffiliateX = OA_Dal::factoryDO($context = 'affiliates_extra');
        $doAffiliateX->postcode = 'ABC 123';
        $affiliateXId = DataGenerator::generateOne($doAffiliateX, true);
        $doAffiliateX->affiliateid = $affiliateXId;
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals(1, $oAudit->contextid);
        $this->assertEquals('', $aAudit['key_desc']);
        $this->assertEquals($aAudit['affiliateid'], $doAffiliateX->affiliateid);

        $doAffiliateX->postcode = 'DEF 456';
        $doAffiliateX->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['postcode']['is'], $doAffiliateX->postcode);
        $this->assertEquals('ABC 123', $aAudit['postcode']['was']);

        $doAffiliateX->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['affiliateid'], $doAffiliateX->affiliateid);

        DataGenerator::cleanUp(['accounts', 'affiliates_extra', 'audit']);
    }

    public function testAuditTracker(): void
    {
        $doTrackers = OA_Dal::factoryDO($context = 'trackers');

        $doTrackers->trackername = 'Tracker A';
        $trackerId = DataGenerator::generateOne($doTrackers, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $trackerId);
        $this->assertEquals($aAudit['key_desc'], $doTrackers->trackername);
        $this->assertEquals($aAudit['trackerid'], $trackerId);
        $this->assertEquals(1, $aAudit['clientid']);
        $this->assertEquals($aAudit['trackername'], $doTrackers->trackername);

        $doTrackers = OA_Dal::staticGetDO('trackers', $trackerId);
        $doTrackers->trackername = 'Tracker B';
        $doTrackers->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['trackername']['is'], $doTrackers->trackername);
        $this->assertEquals('Tracker A', $aAudit['trackername']['was']);

        $doTrackers->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['trackerid'], $trackerId);

        DataGenerator::cleanUp(['accounts', 'trackers', 'audit']);
    }

    public function testAuditCampaign(): void
    {
        $doCampaigns = OA_Dal::factoryDO($context = 'campaigns');

        $doCampaigns->campaignname = 'Campaign A';
        $campaignId = DataGenerator::generateOne($doCampaigns, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $campaignId);
        $this->assertEquals($aAudit['key_desc'], $doCampaigns->campaignname);
        $this->assertEquals($aAudit['campaignid'], $campaignId);
        $this->assertEquals(1, $aAudit['clientid']);
        $this->assertEquals($aAudit['campaignname'], $doCampaigns->campaignname);

        $doCampaigns = OA_Dal::staticGetDO('campaigns', $campaignId);
        $doCampaigns->campaignname = 'Campaign B';
        $doCampaigns->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['campaignname']['is'], $doCampaigns->campaignname);
        $this->assertEquals('Campaign A', $aAudit['campaignname']['was']);

        // The viewwindow is now a property of the campaign, not the campaigns trackers table
        $doCampaigns = OA_Dal::staticGetDO('campaigns', $campaignId);
        // Use 2,360 because previous windows were set to 1 by the generator
        $doCampaigns->viewwindow = random_int(2, 360);
        $doCampaigns->clickwindow = random_int(2, 360);
        $doCampaigns->update();
        $aAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        // Since this is the 2nd OA_AUDIT_ACTION_UPDATE for this test, make sure we only look at the latest record
        $oAudit = array_pop($aAudit);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['viewwindow']['is'], $doCampaigns->viewwindow, 'expected viewwindow=' . $doCampaigns->clickwindow . ' got ' . $aAudit['viewwindow']['is']);
        $this->assertEquals($aAudit['clickwindow']['is'], $doCampaigns->clickwindow, 'expected clickwindow=' . $doCampaigns->clickwindow . ' got ' . $aAudit['clickwindow']['is']);


        $doCampaigns->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['campaignid'], $campaignId);

        DataGenerator::cleanUp(['accounts', 'campaigns', 'audit']);
    }

    public function testAuditCampaignTrackers(): void
    {
        $doCampaignsTrackers = OA_Dal::factoryDO($context = 'campaigns_trackers');

        $doCampaignsTrackers->trackerid = DataGenerator::generateOne('trackers', true);
        $campaign_trackerId = DataGenerator::generateOne($doCampaignsTrackers, true);
        $doCampaignsTrackers = OA_Dal::staticGetDO('campaigns_trackers', $campaign_trackerId);
        $this->assertNotNull($campaign_trackerId, 'failed to insert campaign_tracker');
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $campaign_trackerId, 'expected contextid ' . $campaign_trackerId . ' got ' . $oAudit->contextid);
        $this->assertEquals($aAudit['campaign_trackerid'], $campaign_trackerId, 'expected (details) campaign_trackerid ' . $campaign_trackerId);
        $this->assertEquals($aAudit['campaignid'], $doCampaignsTrackers->campaignid, 'expected (details) campaignid=' . $doCampaignsTrackers->campaignid . ' got ' . $aAudit['campaignid']);
        $this->assertEquals($aAudit['trackerid'], $doCampaignsTrackers->trackerid, 'expected (details) trackerid=' . $doCampaignsTrackers->trackerid . ' got ' . $aAudit['trackerid']);

        $doCampaignsTrackers->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['campaign_trackerid'], $campaign_trackerId, 'expected (details) campaign_trackerid ' . $campaign_trackerId . ' got ' . $aAudit['campaign_trackerid']);

        DataGenerator::cleanUp(['accounts', 'campaigns_trackers', 'audit']);
    }

    public function testAuditCampaignLinkTrackers(): void
    {
        $doCampaigns = OA_Dal::factoryDO('campaigns');

        $doTrackers = OA_Dal::factoryDO($context = 'trackers');
        $doTrackers->clientid = $doCampaigns->clientid;
        $doTrackers->linkcampaigns = 't';

        $trackerId = DataGenerator::generateOne($doTrackers, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(1, $aAudit['clientid']);
        $this->assertEquals($aAudit['trackerid'], $trackerId);

        DataGenerator::cleanUp(['accounts', 'campaigns', 'trackers', 'campaigns_trackers', 'audit']);
    }

    public function testAuditBanner(): void
    {
        $doBanners = OA_Dal::factoryDO($context = 'banners');

        $doBanners->description = 'Banner A';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $bannerId);
        $this->assertEquals($aAudit['key_desc'], $doBanners->description);
        $this->assertEquals($aAudit['bannerid'], $bannerId);
        $this->assertEquals($aAudit['description'], $doBanners->description);
        $this->assertEquals(1, $aAudit['campaignid']);

        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $doBanners->description = 'Banner B';
        $doBanners->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['description']['is'], $doBanners->description);
        $this->assertEquals('Banner A', $aAudit['description']['was']);

        $doBanners->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($aAudit['bannerid'], $bannerId);

        DataGenerator::cleanUp(['accounts', 'banners', 'audit']);
    }

    public function testAuditAcls(): void
    {
        $doBanners = OA_Dal::factoryDO($context = 'acls');

        $doAcls = OA_Dal::factoryDO('acls');
        $aResult = [];

        $doBanners = OA_Dal::factoryDO('banners');
        $bannerId = DataGenerator::generateOne($doBanners, true);

        $doAcls->bannerid = $bannerId;
        $doAcls->logical = 'and';
        $doAcls->type = 'Geo:Country';
        $doAcls->comparison = '==';
        $doAcls->data = 'AF,DZ,AD';
        $doAcls->executionorder = 0;

        $aclsId = DataGenerator::generateOne($doAcls);
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_INSERT);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $bannerId);
        $this->assertEquals($aAudit['key_desc'], $doAcls->type);
        $this->assertEquals($aAudit['bannerid'], $bannerId);
        $this->assertEquals($aAudit['logical'], $doAcls->logical);
        $this->assertEquals($aAudit['type'], $doAcls->type);
        $this->assertEquals($aAudit['comparison'], $doAcls->comparison);
        $this->assertEquals($aAudit['data'], $doAcls->data);
        $this->assertEquals($aAudit['executionorder'], $doAcls->executionorder);

        $doAcls = OA_Dal::staticGetDO('acls', 'bannerid', $bannerId);
        $doAcls->data = 'AX,EZ,AZ';
        $doAcls->update();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_UPDATE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $bannerId);
        $this->assertEquals($aAudit['key_desc'], $doAcls->type);
        $this->assertEquals($aAudit['data']['is'], $doAcls->data);
        $this->assertEquals('AF,DZ,AD', $aAudit['data']['was']);

        $doAcls->delete();
        $oAudit = $this->_fetchAuditRecord($context, OA_AUDIT_ACTION_DELETE);
        $aAudit = unserialize($oAudit->details);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $oAudit->username);
        $this->assertEquals($oAudit->contextid, $bannerId);
        $this->assertEquals($aAudit['key_desc'], $doAcls->type);
        $this->assertEquals($aAudit['bannerid'], $bannerId);
        $this->assertEquals($aAudit['logical'], $doAcls->logical);
        $this->assertEquals($aAudit['type'], $doAcls->type);
        $this->assertEquals($aAudit['comparison'], $doAcls->comparison);
        $this->assertEquals($aAudit['data'], $doAcls->data);
        $this->assertEquals($aAudit['executionorder'], $doAcls->executionorder);

        DataGenerator::cleanUp(['accounts', 'acls', 'audit']);
    }

    public function testAuditAgency(): void
    {
        // insert an agency record
        // audit event 1 & 2
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = 'Agency';
        $doAgency->language = 'French';
        $doAgency->contact = 'Agency Admin';
        $doAgency->email = 'admin@agency.com';
        $agencyId1 = DataGenerator::generateOne($doAgency);

        // change the agency record
        // audit event 3 & 4
        $doAgency = OA_Dal::staticGetDO('agency', $agencyId1);
        $doAgency->name = 'Agency Changed';
        $doAgency->language = 'German';
        $doAgency->contact = 'Agency Admin Changed';
        $doAgency->email = 'newadmin@agency.com';
        $doAgency->update();

        // add a client for this agency
        // audit event 5 & 6
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId1;
        $doClients->clientname = 'Client A';
        $doClients->reportlastdate = '2007-04-03 18:39:45';
        $clientId = DataGenerator::generateOne($doClients);

        // delete the agency record
        // audit event 7-10 (1 agency, 1 client, 2 accounts)
        $doAgency->delete();

        $aAudit = $this->_fetchAuditArrayAll();
        $this->assertEquals(10, count($aAudit), 'wrong number of audit records');

        // test 1: default agency account insert audited
        $this->assertTrue(isset($aAudit[1]));
        $aEvent = $aAudit[1];
        $this->assertIsArray($aEvent);
        $this->assertEquals(1, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_INSERT, $aEvent['actionid']);
        $this->assertEquals('accounts', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertIsArray($aEvent['array']);
        //$this->assertEqual($aEvent['array']['key_field'],0);
        $this->assertEquals('Agency', $aEvent['array']['key_desc']);
        //$this->assertEqual($aEvent['array']['account_id'],0);
        $this->assertEquals('Agency', $aEvent['array']['account_name']);
        $this->assertEquals('MANAGER', $aEvent['array']['account_type']);

        // test 2: new agency insert audited
        $this->assertTrue(isset($aAudit[2]));
        $aEvent = $aAudit[2];
        $this->assertIsArray($aEvent);
        $this->assertEquals(2, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_INSERT, $aEvent['actionid']);
        $this->assertEquals('agency', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertEquals($aEvent['contextid'], $agencyId1);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Agency', $aEvent['array']['key_desc']);
        $this->assertEquals($aEvent['array']['agencyid'], $agencyId1);
        $this->assertEquals('Agency', $aEvent['array']['name']);
        $this->assertEquals('Agency Admin', $aEvent['array']['contact']);


        // test 3: agency account update audited
        $this->assertTrue(isset($aAudit[3]));
        $aEvent = $aAudit[3];
        $this->assertIsArray($aEvent);
        $this->assertEquals(3, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_UPDATE, $aEvent['actionid']);
        $this->assertEquals('agency', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertEquals($aEvent['contextid'], $agencyId1);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Agency Changed', $aEvent['array']['key_desc']);
        $this->assertEquals('Agency Admin Changed', $aEvent['array']['contact']['is']);
        $this->assertEquals('Agency Admin', $aEvent['array']['contact']['was']);
        $this->assertEquals('newadmin@agency.com', $aEvent['array']['email']['is']);
        $this->assertEquals('admin@agency.com', $aEvent['array']['email']['was']);
        $this->assertEquals('Agency Changed', $aEvent['array']['name']['is']);
        $this->assertEquals('Agency', $aEvent['array']['name']['was']);

        // test 4: new agency update audited
        $this->assertTrue(isset($aAudit[4]));
        $aEvent = $aAudit[4];
        $this->assertIsArray($aEvent);
        $this->assertEquals(4, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_UPDATE, $aEvent['actionid']);
        $this->assertEquals('accounts', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        //$this->assertEqual($aEvent['contextid'],$agencyId1);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Agency Changed', $aEvent['array']['key_desc']);
        $this->assertEquals('Agency Changed', $aEvent['array']['account_name']['is']);
        $this->assertEquals('Agency', $aEvent['array']['account_name']['was']);

        // test 5: new agency account update audited
        $this->assertTrue(isset($aAudit[5]));
        $aEvent = $aAudit[5];
        $this->assertIsArray($aEvent);
        $this->assertEquals(5, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_INSERT, $aEvent['actionid']);
        $this->assertEquals('accounts', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        //$this->assertEqual($aEvent['contextid'],$agencyId1);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Client A', $aEvent['array']['key_desc']);
        $this->assertEquals('Client A', $aEvent['array']['account_name']);
        $this->assertEquals('ADVERTISER', $aEvent['array']['account_type']);

        // test 6: new client insert audited
        $this->assertTrue(isset($aAudit[6]));
        $aEvent = $aAudit[6];
        $this->assertIsArray($aEvent);
        $this->assertEquals(6, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_INSERT, $aEvent['actionid']);
        $this->assertEquals('clients', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertEquals($aEvent['contextid'], $clientId);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Client A', $aEvent['array']['key_desc']);
        $this->assertEquals($aEvent['array']['clientid'], $clientId);
        $this->assertEquals('Client A', $aEvent['array']['clientname']);
        $this->assertEquals($aEvent['array']['agencyid'], $agencyId1);

        // test 7: new agency delete audited
        $this->assertTrue(isset($aAudit[7]));
        $aEvent = $aAudit[7];
        $this->assertIsArray($aEvent);
        $this->assertEquals(7, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_DELETE, $aEvent['actionid']);
        $this->assertEquals('agency', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertEquals($aEvent['contextid'], $agencyId1);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Agency Changed', $aEvent['array']['key_desc']);
        $this->assertEquals($aEvent['array']['agencyid'], $agencyId1);
        $this->assertEquals('Agency Changed', $aEvent['array']['name']);

        // test 8: new agency client delete audited
        $this->assertTrue(isset($aAudit[8]));
        $aEvent = $aAudit[8];
        $this->assertIsArray($aEvent);
        $this->assertEquals(8, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_DELETE, $aEvent['actionid']);
        $this->assertEquals('clients', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertEquals($aEvent['contextid'], $clientId);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Client A', $aEvent['array']['key_desc']);
        $this->assertEquals($aEvent['array']['clientid'], $clientId);
        $this->assertEquals('Client A', $aEvent['array']['clientname']);
        $this->assertEquals($aEvent['array']['agencyid'], $agencyId1);

        // test 9: client account delete audited
        $this->assertTrue(isset($aAudit[9]));
        $aEvent = $aAudit[9];
        $this->assertIsArray($aEvent);
        $this->assertEquals(9, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_DELETE, $aEvent['actionid']);
        $this->assertEquals('accounts', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Client A', $aEvent['array']['key_desc']);
        $this->assertEquals('Client A', $aEvent['array']['account_name']);
        $this->assertEquals('ADVERTISER', $aEvent['array']['account_type']);

        // test 10: agency account delete audited
        $this->assertTrue(isset($aAudit[10]));
        $aEvent = $aAudit[10];
        $this->assertIsArray($aEvent);
        $this->assertEquals(10, $aEvent['auditid']);
        $this->assertEquals(OA_AUDIT_ACTION_DELETE, $aEvent['actionid']);
        $this->assertEquals('accounts', $aEvent['context']);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aEvent['username']);
        $this->assertIsArray($aEvent['array']);
        $this->assertEquals('Agency Changed', $aEvent['array']['key_desc']);
        $this->assertEquals('Agency Changed', $aEvent['array']['account_name']);
        $this->assertEquals('MANAGER', $aEvent['array']['account_type']);

        DataGenerator::cleanUp(['accounts', 'agency', 'clients', 'audit']);
    }

    public function testAuditParentId(): void
    {
        // Insert a banner with parents
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->description = 'Banner A';
        $bannerId = DataGenerator::generateOne($doBanners, true);
        $campaignId = DataGenerator::getReferenceId('campaigns');

        // Delete the campaign
        $doCampaigns = OA_Dal::staticGetDO('campaigns', $campaignId);
        $doCampaigns->delete();

        // Test the campaign auditid == banner parentid
        $oAuditCampaign = $this->_fetchAuditRecord('campaigns', OA_AUDIT_ACTION_DELETE);
        $this->assertNull($oAuditCampaign->parentid);

        $oAuditBanner = $this->_fetchAuditRecord('banners', OA_AUDIT_ACTION_DELETE);
        $this->assertEquals($oAuditCampaign->auditid, $oAuditBanner->parentid);

        DataGenerator::cleanUp(['accounts', 'campaigns', 'banners', 'audit']);
    }

    public function getMatchingAudit($aResult, $context, $contextId, $action = null)
    {
        foreach ($aResult as $aAudit) {
            if ($aAudit['context'] == $context && $aAudit['contextid'] == $contextId) {
                if (!empty($action) && $action != $aAudit['actionid']) {
                    continue;
                }
                return $aAudit;
            }
        }
        MAX::raiseError('No matchind audit record, context: ' . $context . ', contextid: ' . $contextId);
        return false;
    }

    /**
     * auditing a more complex scenario
     * create a banner - this should create a default assoc between banner and zone 0
     * create a zone and link the banner to the new zone
     * delete the zone - this should delete the linked assoc
     * delete the banner - this should delete the default assoc between banner and zone 0
     */
    public function testAuditAdZoneAssoc(): void
    {
        global $session;

        // In this test, all ancestors are generated manually, otherwise the
        // DataGenerator will create separate "owning" manager accounts for
        // the banner and the zone; and linking these is not permitted!

        // Insert a common manager account
        $doAgency = OA_Dal::factoryDO('agency');
        $agencyId = DataGenerator::generateOne($doAgency);

        // Insert an advertiser
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->agencyid = $agencyId;
        $advertiserId = DataGenerator::generateOne($doClients);

        // Insert a campaign
        $doCampaigns = OA_Dal::factoryDO('campaigns');
        $doCampaigns->clientid = $advertiserId;
        $campaignId = DataGenerator::generateOne($doCampaigns);

        // Insert a banner
        $doBanners = OA_Dal::factoryDO('banners');
        $doBanners->campaignid = $campaignId;
        $doBanners->description = 'Banner A';
        $bannerId = DataGenerator::generateOne($doBanners);

        // Insert a website
        $doAffiliates = OA_Dal::factoryDO('affiliates');
        $doAffiliates->agencyid = $agencyId;
        $websiteId = DataGenerator::generateOne($doAffiliates);

        // Insert a zone
        $doZones = OA_Dal::factoryDO('zones');
        $doZones->affiliateid = $websiteId;
        $doZones->zonename = 'Zone A';
        $zoneId = DataGenerator::generateOne($doZones);

        // Link the banner and the zone
        $doAdZoneAssoc = OA_Dal::factoryDO('ad_zone_assoc');
        $doAdZoneAssoc->ad_id = $bannerId;
        $doAdZoneAssoc->zone_id = $zoneId;
        $doAdZoneAssoc->link_type = 99;
        $doAdZoneAssoc->priority = 1;
        $doAdZoneAssoc->priority_factor = 2;
        $doAdZoneAssoc->to_be_delivered = 1;
        $adZoneAssocId = $doAdZoneAssoc->insert();

        // deleting a zone should trigger deletion of assocs linked to that zone
        $doZones = OA_Dal::staticGetDO('zones', $zoneId);
        $doZones->delete();

        // deleting a banner should trigger deletion of default assoc
        // (also other zone assocs, could test that by deleting banner without deleting zone)
        $doBanners = OA_Dal::staticGetDO('banners', $bannerId);
        $doBanners->delete();

        $aResult = $this->_fetchAuditArrayAll();

        // Test 1 :test the insert banner audit
        $aAudit = $this->getMatchingAudit($aResult, 'banners', $bannerId, OA_AUDIT_ACTION_INSERT);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $bannerId);
        $this->assertEquals($aAudit['array']['key_desc'], $doBanners->description);
        $this->assertEquals($aAudit['array']['bannerid'], $bannerId);
        $this->assertEquals($aAudit['array']['description'], $doBanners->description);
        $this->assertEquals($aAudit['array']['campaignid'], $doBanners->campaignid);

        // Test 2 :test the insert (default) adzoneassoc audit
        $aAudit = $this->getMatchingAudit($aResult, 'ad_zone_assoc', $adZoneAssocId - 1, OA_AUDIT_ACTION_INSERT);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $adZoneAssocId - 1);
        $this->assertEquals($aAudit['array']['key_desc'], 'Ad #' . $bannerId . ' -> Zone #0');
        $this->assertEquals($aAudit['array']['ad_id'], $bannerId);
        $this->assertEquals(0, $aAudit['array']['zone_id']);
        $this->assertEquals(0, $aAudit['array']['link_type']);
        $this->assertEquals(0, $aAudit['array']['priority']);
        $this->assertEquals(1, $aAudit['array']['priority_factor']);
        $this->assertEquals('null', $aAudit['array']['to_be_delivered']);

        // Test 3 :test the insert zone audit
        $aAudit = $this->getMatchingAudit($aResult, 'zones', $zoneId, OA_AUDIT_ACTION_INSERT);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $zoneId);
        $this->assertEquals($aAudit['array']['key_desc'], $doZones->zonename);
        $this->assertEquals($aAudit['array']['zoneid'], $zoneId);
        $this->assertEquals($aAudit['array']['zonename'], $doZones->zonename);
        $this->assertEquals($aAudit['array']['affiliateid'], $doZones->affiliateid);

        // Test 4: test the insert (user linked) adzoneassoc audit
        $aAudit = $this->getMatchingAudit($aResult, 'ad_zone_assoc', $adZoneAssocId, OA_AUDIT_ACTION_INSERT);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $adZoneAssocId);
        $this->assertEquals($aAudit['array']['key_desc'], 'Ad #' . $bannerId . ' -> Zone #' . $zoneId);
        $this->assertEquals($aAudit['array']['ad_id'], $bannerId);
        $this->assertEquals($aAudit['array']['zone_id'], $zoneId);
        $this->assertEquals(99, $aAudit['array']['link_type']);
        $this->assertEquals(1, $aAudit['array']['priority']);
        $this->assertEquals(2, $aAudit['array']['priority_factor']);
        $this->assertEquals('true', $aAudit['array']['to_be_delivered']);

        // Test 5 :test the delete zone audit
        $aAudit = $this->getMatchingAudit($aResult, 'zones', $zoneId, OA_AUDIT_ACTION_DELETE);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $zoneId);
        $this->assertEquals($aAudit['array']['key_desc'], $doZones->zonename);
        $this->assertEquals($aAudit['array']['zoneid'], $zoneId);
        $this->assertEquals($aAudit['array']['zonename'], $doZones->zonename);
        $this->assertEquals($aAudit['array']['affiliateid'], $doZones->affiliateid);

        // Test 6: test the delete (user linked) adzoneassoc audit
        $aAudit = $this->getMatchingAudit($aResult, 'ad_zone_assoc', $adZoneAssocId, OA_AUDIT_ACTION_DELETE);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $adZoneAssocId);
        $this->assertEquals($aAudit['array']['key_desc'], 'Ad #' . $bannerId . ' -> Zone #' . $zoneId);
        $this->assertEquals($aAudit['array']['ad_id'], $bannerId);
        $this->assertEquals($aAudit['array']['zone_id'], $zoneId);
        $this->assertEquals(99, $aAudit['array']['link_type']);
        $this->assertEquals(1, $aAudit['array']['priority']);
        $this->assertEquals(2, $aAudit['array']['priority_factor']);
        $this->assertEquals('true', $aAudit['array']['to_be_delivered']);

        // Test 7 :test the delete banner audit
        $aAudit = $this->getMatchingAudit($aResult, 'banners', $bannerId, OA_AUDIT_ACTION_DELETE);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $bannerId);
        $this->assertEquals($aAudit['array']['key_desc'], $doBanners->description);
        $this->assertEquals($aAudit['array']['bannerid'], $bannerId);
        $this->assertEquals($aAudit['array']['description'], $doBanners->description);
        $this->assertEquals($aAudit['array']['campaignid'], $doBanners->campaignid);

        // Test 8: test the delete (default) audit result
        $aAudit = $this->getMatchingAudit($aResult, 'ad_zone_assoc', $adZoneAssocId - 1, OA_AUDIT_ACTION_DELETE);
        $this->assertEquals(OA_TEST_AUDIT_USERNAME, $aAudit['username']);
        $this->assertEquals($aAudit['contextid'], $adZoneAssocId - 1);
        $this->assertEquals($aAudit['array']['key_desc'], 'Ad #' . $bannerId . ' -> Zone #0');
        $this->assertEquals($aAudit['array']['ad_id'], $bannerId);
        $this->assertEquals(0, $aAudit['array']['zone_id']);
        $this->assertEquals(0, $aAudit['array']['link_type']);
        $this->assertEquals(0, $aAudit['array']['priority']);
        $this->assertEquals(1, $aAudit['array']['priority_factor']);
        $this->assertEquals('true', $aAudit['array']['to_be_delivered']);

        DataGenerator::cleanUp(['accounts', 'banners', 'zones', 'ad_zone_assoc', 'audit']);
    }

    public function generateAccountId()
    {
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_name = 'Default Manager';
        $doAccounts->account_type = OA_ACCOUNT_MANAGER;
        return DataGenerator::generateOne($doAccounts);
    }
}
