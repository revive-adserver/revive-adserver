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

namespace RV\Tests\Integration\OA\Upgrade;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RV\Tests\TestCase;
use Language_Loader;
use OA_Dal_ApplicationVariables;
use OA_Dal;
use DataGenerator;
use OA_Upgrade_Login;
use RV\Manager\PasswordManager;
use OA_Auth;
use OA_Permission;
use Plugins_Authentication;
use DataObjects_Users;
use RV\Auth\AuthContext;

require_once MAX_PATH . '/lib/OA/Upgrade/Upgrade.php';
require_once MAX_PATH . '/lib/OA/Upgrade/Login.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
#[Group('up')]
class LoginTest extends TestCase
{
    private array $originalSession;
    private array $originalCookies;
    private $originalAdminAccountId;
    private int $adminAccountId;
    private int $userId;

    protected function setUp(): void
    {
        $this->originalSession = $GLOBALS['session'] ?? [];
        $this->originalCookies = $_COOKIE;
        $this->originalAdminAccountId = OA_Dal_ApplicationVariables::get('admin_account_id');
        $account = OA_Dal::factoryDO('accounts');
        $account->account_type = OA_ACCOUNT_ADMIN;
        $this->adminAccountId = DataGenerator::generateOne($account);
        OA_Dal_ApplicationVariables::set('admin_account_id', $this->adminAccountId);
        // An unrelated administrator must never be selected as a fallback.
        $this->createUser('other-admin');
        $this->userId = $this->createUser('migrated-admin');
        phpAds_clearSession();
        $_COOKIE['sessionID'] = bin2hex(random_bytes(16));
        $GLOBALS['session']['installer-state'] = ['database' => true];
        $GLOBALS['session'][OA_Upgrade_Login::SESSION_PASSWORD_HASH] = PasswordManager::getPasswordHash('legacy-password');
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp(['session']);
        if ($this->originalAdminAccountId === null) {
            OA_Dal_ApplicationVariables::delete('admin_account_id');
        } else {
            OA_Dal_ApplicationVariables::set('admin_account_id', $this->originalAdminAccountId);
        }
        $GLOBALS['session'] = $this->originalSession;
        $_COOKIE = $this->originalCookies;
    }

    private function createUser(string $username): int
    {
        $user = OA_Dal::factoryDO('users');
        $user->username = $username;
        $user->default_account_id = $this->adminAccountId;
        $user->password = md5('legacy-password');
        $userId = DataGenerator::generateOne($user);
        $association = OA_Dal::factoryDO('account_user_assoc');
        $association->user_id = $userId;
        $association->account_id = $this->adminAccountId;
        DataGenerator::generateOne($association);
        return $userId;
    }

    private function userSession(): void
    {
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $GLOBALS['session']['user'] = OA_Auth::getSessionData($user)['user'];
    }

    /**
     * The test needs phpAds_installing undefined, which other test files define
     * when they are loaded.
     */
    #[RunInSeparateProcess]
    public function testUpgradesSessionAndPasswordAndRestoresItWithNormalPermissionChecks(): void
    {
        $this->userSession();
        phpAds_SessionDataStore();
        $oldId = $_COOKIE['sessionID'];

        $this->assertTrue((bool) OA_Upgrade_Login::upgradeSession());
        $this->assertNotEquals($_COOKIE['sessionID'], $oldId);
        $this->assertFalse((bool) OA_Dal::staticGetDO('session', $oldId));

        // Fetch without the installer exemption, as the AJAX job endpoints do.
        $this->assertFalse(defined('phpAds_installing'));
        phpAds_clearSession();
        phpAds_SessionDataFetch();
        $this->assertTrue((bool) OA_Auth::isLoggedIn());
        $this->assertEquals(OA_Permission::getUserId(), $this->userId);
        $this->assertTrue((bool) OA_Permission::isUserLinkedToAdmin());
        $this->assertEquals(['database' => true], $GLOBALS['session']['installer-state']);
        $this->assertFalse(isset($GLOBALS['session'][OA_Upgrade_Login::SESSION_PASSWORD_HASH]));
        $record = OA_Dal::staticGetDO('session', $_COOKIE['sessionID']);
        $this->assertEquals($this->userId, $record->user_id);
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $this->assertTrue(PasswordManager::verifyPassword('legacy-password', $user->password));
        $otherUser = OA_Dal::staticGetDO('users', 'username', 'other-admin');
        $this->assertEquals($otherUser->password, md5('legacy-password'));
        $plugin = new Plugins_Authentication();
        $authenticated = $plugin->checkPassword('migrated-admin', 'legacy-password', false);
        $this->assertInstanceOf(DataObjects_Users::class, $authenticated);
        $this->assertTrue($authenticated instanceof \DataObjects_Users && !$authenticated->isResetRequired());
    }

    public function testRefreshesExistingUserFromDatabase(): void
    {
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $GLOBALS['session']['user'] = OA_Auth::getSessionData($user)['user'];
        $GLOBALS['session']['user']->aUser['username'] = 'stale-username';
        $this->assertTrue((bool) OA_Upgrade_Login::upgradeSession());
        $this->assertEquals(OA_Permission::getUserId(), $this->userId);
        $this->assertEquals('migrated-admin', $GLOBALS['session']['user']->aUser['username']);
    }

    public function testPreservesModernHashWhenNoPasswordUpgradeIsPending(): void
    {
        $passwordHash = $GLOBALS['session'][OA_Upgrade_Login::SESSION_PASSWORD_HASH];
        unset($GLOBALS['session'][OA_Upgrade_Login::SESSION_PASSWORD_HASH]);
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $user->password = $passwordHash;
        $user->update();
        $GLOBALS['session']['user'] = OA_Auth::getSessionData($user)['user'];

        $this->assertTrue((bool) OA_Upgrade_Login::upgradeSession());
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $this->assertEquals($user->password, $passwordHash);
    }

    public function testRejectsSessionWithoutUser(): void
    {
        // Upgrades from before 3.0 logged in without a user, which is no longer supported
        foreach (['migrated-admin', 'missing-admin', ''] as $username) {
            $user = OA_Dal::factoryDO('users');
            $user->user_id = -1;
            $user->username = $username;
            $GLOBALS['session']['user'] = OA_Auth::getSessionData($user, true)['user'];
            $GLOBALS['session']['user']->aAccount['account_type'] = OA_ACCOUNT_ADMIN;
            $oldId = $_COOKIE['sessionID'];
            $this->assertFalse((bool) OA_Upgrade_Login::upgradeSession());
            $this->assertEquals($_COOKIE['sessionID'], $oldId);
            $this->assertEquals(-1, OA_Permission::getUserId());
        }
    }

    public function testRejectsUserWithoutAdministratorAssociation(): void
    {
        $this->userSession();
        $association = OA_Dal::factoryDO('account_user_assoc');
        $association->user_id = $this->userId;
        $association->delete();
        $this->assertFalse((bool) OA_Upgrade_Login::upgradeSession());
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $this->assertEquals($user->password, md5('legacy-password'));
    }

    public function testRequiresAuthenticatedUiSession(): void
    {
        $this->assertFalse((bool) OA_Upgrade_Login::upgradeSession());
        $user = OA_Dal::staticGetDO('users', $this->userId);
        $GLOBALS['session']['user'] = OA_Auth::getSessionData($user, false, AuthContext::API)['user'];
        $this->assertFalse((bool) OA_Upgrade_Login::upgradeSession());
        $this->assertEquals(AuthContext::API, $GLOBALS['session']['user']->context);
    }

    /**
     * A blocked administrator has to know that the password wasn't even checked
     */
    public function testTellsBlockedAdministratorsToWait(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $aPost = $_POST;
        Language_Loader::load('default', 'en');

        // The credentials are only checked if an installation is detected
        OA_Dal_ApplicationVariables::set('oa_version', VERSION);
        $GLOBALS['_MAX']['CONF']['openads']['installed'] = 1;
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $_POST = ['username' => 'migrated-admin', 'password' => 'wrong'];

        try {
            $this->assertFalse((bool) OA_Upgrade_Login::checkLogin());
            $this->assertSame($GLOBALS['strUsernameOrPasswordWrong'], OA_Upgrade_Login::getFailureMessage());

            $_POST['password'] = 'legacy-password';
            $this->assertFalse((bool) OA_Upgrade_Login::checkLogin());
            $this->assertSame($GLOBALS['strTooManyLoginAttempts'], OA_Upgrade_Login::getFailureMessage());
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
            $_POST = $aPost;
            OA_Dal_ApplicationVariables::delete('oa_version');
        }
    }
}
