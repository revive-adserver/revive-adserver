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

namespace RV\Tests\Integration\OA;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use DataGenerator;
use OA_Preferences;
use OA_Dal;
use OA_Permission_User;
use Date;
use Date_TimeZone;
use OX_Admin_Timezones;

require_once MAX_PATH . '/lib/OA/Preferences.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the core OA_Preferences class.
 *
 * @package    OpenXPermission
 * @subpackage TestSuite
 */
#[Group('dal')]
class PreferencesTest extends TestCase
{
    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    /**
     * A method to test the OA_Preferences::loadPreferences() method
     * when the preferences should be loaded in a one-dimensional
     * array.
     */
    public function testLoadPreferencesOneDimensional(): void
    {
        // Test 1: Test with no user logged in, and ensure that no
        //         preferences are loaded.
        unset($GLOBALS['_MAX']['PREF']);
        unset($GLOBALS['_MAX']['CONF']['max']['language']);

        OA_Preferences::loadPreferences();
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Test 2: Test with no user logged in, and ensure that no
        //         preferences are loaded, and that esisting preferences
        //         that may exist are removed.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Create the admin account
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_name = 'System Administrator';
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $adminAccountId = DataGenerator::generateOne($doAccounts);

        // Create a user
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->contact_name = 'Andrew Hill';
        $doUsers->email_address = 'andrew.hill@openads.org';
        $doUsers->username = 'admin';
        $doUsers->password = md5('password');
        $doUsers->default_account_id = $adminAccountId;
        $userId = DataGenerator::generateOne($doUsers);

        // Create admin association
        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = $adminAccountId;
        $doAUA->user_id = $userId;
        $doAUA->insert();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 3: Test with the admin account logged in, but no preferences in
        //         the system, and ensure that no preferences are loaded, and
        //         that esisting preferences that may exist are removed.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Prepare a fake preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'preference_1';
        $doPreferences->account_type = OA_ACCOUNT_ADMIN;
        $preferenceId = DataGenerator::generateOne($doPreferences);

        // Test 4: Test with the admin user logged in, and a preference in
        //         the system, but no preference values set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Insert a fake preference value
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'foo!';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 5: Test with the admin account logged in, a preference in the
        //         system, and a preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);

        // Prepare a second fake preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'preference_2';
        $doPreferences->account_type = OA_ACCOUNT_MANAGER;
        $preferenceId = DataGenerator::generateOne($doPreferences);

        // Test 6: Test with the admin account logged in, two preferences in the
        //         system, and one preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);

        // Insert a second fake preference value
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'bar!';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 7: Test with the admin account logged in, two preferences in the
        //         system, and two preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']);

        // Create a manager "agency" and account
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = 'Manager Account';
        $doAgency->contact = 'Andrew Hill';
        $doAgency->email = 'andrew.hill@openads.org';
        $managerAgencyId = DataGenerator::generateOne($doAgency);

        // Get the account ID for the manager "agency"
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->find();
        $doAgency->fetch();
        $aAgency = $doAgency->toArray();
        $managerAccountId = $aAgency['account_id'];

        // Update the existing user to log into the manager account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $managerAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 8: Test with the manager account logged in, two preferences in the
        //         system, and two preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']);

        // Overwrite preference_2 at the manager account level
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $managerAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'baz!';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 9: Test with the manager account logged in, two preferences in the
        //         system, two preference value set for the admin account, with
        //         one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']);

        // Update the existing user to log into the admin account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $adminAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 10: Test with the admin account logged in, two preferences in the
        //          system, two preference value set for the admin account, with
        //          one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']);

        // Create an advertiser "client" and account, owned by the manager
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->contact = 'Andrew Hill';
        $doClients->email = 'andrew.hill@openads.org';
        $doClients->agencyid = $managerAgencyId;
        $advertiserClientId = DataGenerator::generateOne($doClients);

        // Get the account ID for the advertiser "client"
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientid = $advertiserClientId;
        $doClients->find();
        $doClients->fetch();
        $aAdvertiser = $doClients->toArray();
        $advertiserAccountId = $aAdvertiser['account_id'];

        // Update the existing user to log into the advertiser account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $advertiserAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 11: Test with the advertiser account logged in, two preferences in the
        //          system, two preference value set for the admin account, with
        //          one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']);

        // Prepare a third fake preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'preference_3';
        $doPreferences->account_type = OA_ACCOUNT_ADVERTISER;
        $preferenceId = DataGenerator::generateOne($doPreferences);

        // Insert a third fake preference value
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'Admin Preference for Preference 3';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 12: Test with the advertiser account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertEquals('Admin Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']);

        // Overwrite preference_3 at the advertiser account level
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'Advertiser Preference for Preference 3';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 13: Test with the advertiser account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account, and another
        //          overwritten by the advertiser account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertEquals('Advertiser Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']);

        // Update the existing user to log into the manager account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $managerAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 14: Test with the manager account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account, and another
        //          overwritten by the advertiser account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertEquals('Admin Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']);

        // Update the existing user to log into the admin account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $adminAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 14: Test with the admin account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account, and another
        //          overwritten by the advertiser account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertEquals('Admin Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']);

        // Test 15: Test that with the admin account logged in, but no language preference (nor config language) that english is returned

        // Update the existing user to clear the language field
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->language = '';
        $doUsers->update();

        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['language']);
        $this->assertEquals('en', $GLOBALS['_MAX']['PREF']['language']);

        // Test 16: Test that if we set a default in the conf array and have no user pref, this is returned:
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'de';
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['language']);
        $this->assertEquals('de', $GLOBALS['_MAX']['PREF']['language']);

        // Test 17: Test that if we set a default in the conf array and have no user pref, this is returned:
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['language']);
        $this->assertEquals('de', $GLOBALS['_MAX']['PREF']['language']);

        // Test 18: Test that if we have a language set for the user, this is returned:
        $doUsers->language = 'pt_BR';
        $doUsers->update();

        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences();
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['language']);
        $this->assertEquals('pt_BR', $GLOBALS['_MAX']['PREF']['language']);
    }

    /**
     * A method to test the OA_Preferences::loadPreferences() method
     * when the preferences should be loaded in a two-dimensional
     * array.
     */
    public function testLoadPreferencesTwoDimensional(): void
    {
        // Test 1: Test with no user logged in, and ensure that no
        //         preferences are loaded.
        unset($GLOBALS['_MAX']['PREF']);
        unset($GLOBALS['_MAX']['CONF']['max']['language']);

        OA_Preferences::loadPreferences(true);
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Test 2: Test with no user logged in, and ensure that no
        //         preferences are loaded, and that esisting preferences
        //         that may exist are removed.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Create the admin account
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_name = 'System Administrator';
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $adminAccountId = DataGenerator::generateOne($doAccounts);

        // Create a user
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->contact_name = 'Andrew Hill';
        $doUsers->email_address = 'andrew.hill@openads.org';
        $doUsers->username = 'admin';
        $doUsers->password = md5('password');
        $doUsers->default_account_id = $adminAccountId;
        $userId = DataGenerator::generateOne($doUsers);

        // Create admin association
        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = $adminAccountId;
        $doAUA->user_id = $userId;
        $doAUA->insert();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 3: Test with the admin account logged in, but no preferences in
        //         the system, and ensure that no preferences are loaded, and
        //         that esisting preferences that may exist are removed.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Prepare a fake preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'preference_1';
        $doPreferences->account_type = OA_ACCOUNT_ADMIN;
        $preferenceId = DataGenerator::generateOne($doPreferences);

        // Test 4: Test with the admin user logged in, and a preference in
        //         the system, but no preference values set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertEquals([], $GLOBALS['_MAX']['PREF']);

        // Insert a fake preference value
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'foo!';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 5: Test with the admin account logged in, a preference in the
        //         system, and a preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);

        // Prepare a second fake preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'preference_2';
        $doPreferences->account_type = OA_ACCOUNT_MANAGER;
        $preferenceId = DataGenerator::generateOne($doPreferences);

        // Test 6: Test with the admin account logged in, two preferences in the
        //         system, and one preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(1, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);

        // Insert a second fake preference value
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'bar!';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 7: Test with the admin account logged in, two preferences in the
        //         system, and two preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);

        // Create a manager "agency" and account
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->name = 'Manager Account';
        $doAgency->contact = 'Andrew Hill';
        $doAgency->email = 'andrew.hill@openads.org';
        $managerAgencyId = DataGenerator::generateOne($doAgency);

        // Get the account ID for the manager "agency"
        $doAgency = OA_Dal::factoryDO('agency');
        $doAgency->find();
        $doAgency->fetch();
        $aAgency = $doAgency->toArray();
        $managerAccountId = $aAgency['account_id'];

        // Update the existing user to log into the manager account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $managerAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 8: Test with the manager account logged in, two preferences in the
        //         system, and two preference value set for the admin account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);

        // Overwrite preference_2 at the manager account level
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $managerAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'baz!';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 9: Test with the manager account logged in, two preferences in the
        //         system, two preference value set for the admin account, with
        //         one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);

        // Update the existing user to log into the admin account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $adminAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 10: Test with the admin account logged in, two preferences in the
        //          system, two preference value set for the admin account, with
        //          one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);

        // Create an advertiser "client" and account, owned by the manager
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->contact = 'Andrew Hill';
        $doClients->email = 'andrew.hill@openads.org';
        $doClients->agencyid = $managerAgencyId;
        $advertiserClientId = DataGenerator::generateOne($doClients);

        // Get the account ID for the advertiser "client"
        $doClients = OA_Dal::factoryDO('clients');
        $doClients->clientid = $advertiserClientId;
        $doClients->find();
        $doClients->fetch();
        $aAdvertiser = $doClients->toArray();
        $advertiserAccountId = $aAdvertiser['account_id'];

        // Update the existing user to log into the advertiser account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $advertiserAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 11: Test with the advertiser account logged in, two preferences in the
        //          system, two preference value set for the admin account, with
        //          one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(3, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);

        // Prepare a third fake preference
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_name = 'preference_3';
        $doPreferences->account_type = OA_ACCOUNT_ADVERTISER;
        $preferenceId = DataGenerator::generateOne($doPreferences);

        // Insert a third fake preference value
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $adminAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'Admin Preference for Preference 3';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 12: Test with the advertiser account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADVERTISER, $GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['value']);
        $this->assertEquals('Admin Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']['value']);

        // Overwrite preference_3 at the advertiser account level
        $doAccount_Preference_Assoc = OA_Dal::factoryDO('account_preference_assoc');
        $doAccount_Preference_Assoc->account_id = $advertiserAccountId;
        $doAccount_Preference_Assoc->preference_id = $preferenceId;
        $doAccount_Preference_Assoc->value = 'Advertiser Preference for Preference 3';
        DataGenerator::generateOne($doAccount_Preference_Assoc);

        // Test 13: Test with the advertiser account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account, and another
        //          overwritten by the advertiser account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADVERTISER, $GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['value']);
        $this->assertEquals('Advertiser Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']['value']);

        // Update the existing user to log into the manager account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $managerAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 14: Test with the manager account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account, and another
        //          overwritten by the advertiser account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('baz!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADVERTISER, $GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['value']);
        $this->assertEquals('Admin Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']['value']);

        // Update the existing user to log into the admin account by default
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $doUsers->default_account_id = $adminAccountId;
        $doUsers->update();

        // Ensure this user is "logged in"
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin';
        $doUsers->find();
        $doUsers->fetch();
        $oUser = new OA_Permission_User($doUsers);
        global $session;
        $session['user'] = $oUser;

        // Test 14: Test with the admin account logged in, three preferences in the
        //          system, three preference value set for the admin account, with
        //          one of them overwritten by the manager account, and another
        //          overwritten by the advertiser account.
        $GLOBALS['_MAX']['PREF'] = ['foo' => 'bar'];
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        OA_Preferences::loadPreferences(true);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']));
        $this->assertEquals(4, count($GLOBALS['_MAX']['PREF']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_1']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADMIN, $GLOBALS['_MAX']['PREF']['preference_1']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertEquals('foo!', $GLOBALS['_MAX']['PREF']['preference_1']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_2']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertEquals(OA_ACCOUNT_MANAGER, $GLOBALS['_MAX']['PREF']['preference_2']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertEquals('bar!', $GLOBALS['_MAX']['PREF']['preference_2']['value']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']);
        $this->assertTrue(is_array($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertEquals(2, count($GLOBALS['_MAX']['PREF']['preference_3']));
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertEquals(OA_ACCOUNT_ADVERTISER, $GLOBALS['_MAX']['PREF']['preference_3']['account_type']);
        $this->assertNotNull($GLOBALS['_MAX']['PREF']['preference_3']['value']);
        $this->assertEquals('Admin Preference for Preference 3', $GLOBALS['_MAX']['PREF']['preference_3']['value']);
    }

    public function testIsValidValueForTimezones(): void
    {
        foreach (['', 'UTC', 'Europe/Rome', 'US/Eastern', 'CET'] as $value) {
            $this->assertTrue(OA_Preferences::isValidValue('timezone', $value), $value);
        }
        foreach (['MIT', 'BET', 'AGT', 'VST', 'SystemV/YST9', 'foo', "UTC\n", ['UTC']] as $value) {
            $this->assertFalse(OA_Preferences::isValidValue('timezone', $value));
        }
    }

    public function testTimezonesOfferedAreValid(): void
    {
        require_once MAX_PATH . '/lib/OX/Admin/Timezones.php';

        foreach (array_keys(OX_Admin_Timezones::availableTimezones()) as $timezone) {
            $this->assertTrue(OX_Admin_Timezones::isValid($timezone), $timezone);
        }
    }

    public function testDatesCanBeConvertedToUnknownTimezones(): void
    {
        foreach (['MIT', 'BET', 'AGT', 'VST', 'SystemV/YST9'] as $timezone) {
            $oDate = new Date('2026-12-23 12:00:00');
            $oDate->setTZbyID('Europe/Rome');
            $oDate->convertTZ(new Date_TimeZone($timezone));
            $this->assertMatchesRegularExpression('/^2026-12-2\d \d\d:00:00$/', $oDate->format('%Y-%m-%d %H:%M:%S'));
        }
    }

    public function _createPreferences($aPrefs)
    {
        foreach ($aPrefs as $prefName => $prefId) {
            $doPreferences = OA_Dal::factoryDO('preferences');
            $doPreferences->preference_id = $prefId;
            $doPreferences->preference_name = $prefName;
            $doPreferences->account_type = 'ADMIN';
            DataGenerator::generateOne($doPreferences);
        }
    }

    public function testCacheGetPreferenceIds(): void
    {
        $expectedPrefs = [
            'pref1' => 1,
            'pref2' => 2,
        ];
        $this->_createPreferences($expectedPrefs);

        $prefs = OA_Preferences::getPreferenceIds([''], 'ADMIN');
        $this->assertEquals([], $prefs);
        $prefs = OA_Preferences::getCachedPreferencesIds([''], 'ADMIN');
        $this->assertEquals([], $prefs);

        $expectedPref1 = ['pref1' => 1];
        $prefs = OA_Preferences::getPreferenceIds(['pref1'], 'ADMIN');
        $this->assertEquals($expectedPref1, $prefs);
        $prefs = OA_Preferences::getCachedPreferencesIds(['pref1'], 'ADMIN');
        $this->assertEquals($expectedPref1, $prefs);

        $prefs = OA_Preferences::getPreferenceIds(['pref1', 'pref2'], 'ADMIN');
        $this->assertEquals($expectedPrefs, $prefs);
        $prefs = OA_Preferences::getCachedPreferencesIds(['pref1', 'pref2'], 'ADMIN');
        $this->assertEquals($expectedPrefs, $prefs);
        // change one of the cached preferences and check that getCachedPreferencesIds() still returns
        // old values
        $doPreferences = OA_Dal::factoryDO('preferences');
        $doPreferences->preference_id = 1;
        $doPreferences->preference_name = 'test';
        $doPreferences->update();
        $prefs = OA_Preferences::getCachedPreferencesIds(['pref1', 'pref2'], 'ADMIN');
        $this->assertEquals($expectedPrefs, $prefs);
        $prefs = OA_Preferences::getCachedPreferencesIds(['test'], 'ADMIN');
        $this->assertEquals(['test' => 1], $prefs);
    }

    public function testCachePreferences(): void
    {
        $prefsNames = ['pref1', 'pref2'];
        $accountId = 1;

        $prefs = OA_Preferences::cachePreferences($accountId, $prefsNames);
        $this->assertEquals([], $prefs);

        // cache preferences
        $prefsValues = [
            'pref1' => 'val1',
            'pref2' => 'val2',
        ];
        OA_Preferences::cachePreferences($accountId, $prefsValues, false);

        // check that preferences were cached
        $prefs = OA_Preferences::cachePreferences($accountId, $prefsNames);
        $this->assertEquals($prefs, $prefsValues);

        // check that different account is not cached
        $prefs = OA_Preferences::cachePreferences(2, $prefsNames);
        $this->assertEquals([], $prefs);
    }

    public function _addPrefsToAccount($prefs, $accountId)
    {
        foreach ($prefs as $prefId => $prefVal) {
            $doAccount_preference_assoc = OA_Dal::factoryDO('account_preference_assoc');
            $doAccount_preference_assoc->account_id = $accountId;
            $doAccount_preference_assoc->preference_id = $prefId;
            $doAccount_preference_assoc->value = $prefVal;
            DataGenerator::generateOne($doAccount_preference_assoc);
        }
    }

    public function testLoadPreferencesByNameAndAccount(): void
    {
        // clean cache
        OA_Preferences::cachePreferences(null, [], null, true);
        $prefs = OA_Preferences::loadPreferencesByNameAndAccount($accountId = 1, ['pref1'], 'ADMIN');
        $this->assertEquals([], $prefs);
        // add prefs
        $prefsNamesIds = [
            'pref1' => 1,
            'pref2' => 2,
        ];
        $this->_createPreferences($prefsNamesIds);
        $this->_addPrefsToAccount([1 => 'pref1val'], $accountId);
        $prefs = OA_Preferences::loadPreferencesByNameAndAccount($accountId, ['pref1'], 'ADMIN');
        $this->assertEquals(['pref1' => 'pref1val'], $prefs);

        $this->_addPrefsToAccount([2 => 'pref2val'], $accountId);
        $prefs = OA_Preferences::loadPreferencesByNameAndAccount($accountId, ['pref1', 'pref2'], 'ADMIN');
        $this->assertEquals(['pref1' => 'pref1val', 'pref2' => 'pref2val'], $prefs);

        $prefs = OA_Preferences::loadPreferencesByNameAndAccount(2, ['pref1'], 'ADMIN');
        $this->assertEquals([], $prefs);
    }
}
