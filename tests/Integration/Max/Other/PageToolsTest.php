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

namespace RV\Tests\Integration\Max\Other;

use DataGenerator;
use Language_Loader;
use OA_Admin_UI;
use OA_Dal;
use OA_Dal_ApplicationVariables;
use OA_Permission;
use OA_Permission_User;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Admin/UI.php';
require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Permission.php';
require_once MAX_PATH . '/lib/OA/Permission/User.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/www/admin/lib-sessions.inc.php';

#[Group('mol')]
class PageToolsTest extends TestCase
{
    private $savedSession;
    private $savedTools;

    protected function setUp(): void
    {
        parent::setUp();

        $this->savedSession = $GLOBALS['session'] ?? null;
        $this->savedTools = OA_Admin_UI::getInstance()->aTools;
        Language_Loader::load('default');

        // Without an admin account, every user is considered an admin
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        DataGenerator::generateOne($doAccounts);
    }

    protected function tearDown(): void
    {
        $GLOBALS['session'] = $this->savedSession;
        OA_Admin_UI::getInstance()->aTools = $this->savedTools;
        OA_Dal_ApplicationVariables::delete('admin_account_id');
        DataGenerator::cleanUp(['account_user_assoc', 'account_user_permission_assoc']);

        parent::tearDown();
    }

    public function testTrackerDeleteIsShownWithoutTheDeletePermission(): void
    {
        $this->loginAsManager([]);
        $this->assertFalse(OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE));
        $this->assertSame(
            ['iconTrackerDuplicate', 'iconTrackerMove', 'iconDelete'],
            $this->getTools(static fn () => addTrackerPageTools(1, 2, [])),
        );

        $this->loginAsManager([OA_PERM_MANAGER_DELETE]);
        $this->assertSame(
            ['iconTrackerDuplicate', 'iconTrackerMove', 'iconDelete'],
            $this->getTools(static fn () => addTrackerPageTools(1, 2, [])),
        );
    }

    public function testBannerToolsAreHiddenFromAdvertisers(): void
    {
        $addTools = static fn () => addBannerPageTools(1, 2, 3, [], [], ['clientid' => 1, 'campaignid' => 2, 'bannerid' => 3]);

        $clientId = DataGenerator::generateOne('clients', true);
        $this->login(OA_Dal::staticGetDO('clients', $clientId)->account_id, [OA_PERM_BANNER_EDIT]);
        $this->assertSame([], $this->getTools($addTools));

        $this->loginAsManager([]);
        $this->assertSame(['iconBannerDuplicate', 'iconBannerMove'], $this->getTools($addTools));

        $this->loginAsManager([OA_PERM_MANAGER_DELETE]);
        $this->assertSame(['iconBannerDuplicate', 'iconBannerMove', 'iconDelete'], $this->getTools($addTools));
    }

    private function loginAsManager(array $aPermissions): void
    {
        $agencyId = DataGenerator::generateOne('agency');
        $this->login(OA_Dal::staticGetDO('agency', $agencyId)->account_id, $aPermissions);
    }

    private function login($accountId, array $aPermissions): void
    {
        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = uniqid('user');
        $doUsers->default_account_id = $accountId;
        $userId = DataGenerator::generateOne($doUsers);

        OA_Permission::setAccountAccess($accountId, $userId);
        OA_Permission::storeUserAccountsPermissions($aPermissions, $accountId, $userId);

        // Without a session cookie, getting the token starts a new session, with no user
        $_COOKIE['sessionID'] = str_repeat('0', 32);
        $GLOBALS['session']['user'] = new OA_Permission_User(OA_Dal::staticGetDO('users', $userId));
        $GLOBALS['session']['token'] = 'token';
    }

    private function getTools(callable $addTools): array
    {
        $oUI = OA_Admin_UI::getInstance();
        $oUI->aTools = [];
        $addTools();

        return array_column($oUI->aTools, 'iconClass');
    }
}
