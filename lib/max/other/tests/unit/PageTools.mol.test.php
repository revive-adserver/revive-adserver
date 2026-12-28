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

require_once MAX_PATH . '/lib/OA/Admin/UI.php';
require_once MAX_PATH . '/lib/OA/Dal/ApplicationVariables.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Permission.php';
require_once MAX_PATH . '/lib/OA/Permission/User.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/max/other/html.php';
require_once MAX_PATH . '/www/admin/lib-sessions.inc.php';

class Test_PageTools extends UnitTestCase
{
    private $savedSession;
    private $savedTools;

    public function setUp()
    {
        $this->savedSession = $GLOBALS['session'] ?? null;
        $this->savedTools = OA_Admin_UI::getInstance()->aTools;
        Language_Loader::load('default');

        // Without an admin account, every user is considered an admin
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        DataGenerator::generateOne($doAccounts);
    }

    public function tearDown()
    {
        $GLOBALS['session'] = $this->savedSession;
        OA_Admin_UI::getInstance()->aTools = $this->savedTools;
        OA_Dal_ApplicationVariables::delete('admin_account_id');
        DataGenerator::cleanUp(['account_user_assoc', 'account_user_permission_assoc']);
    }

    public function testTrackerDeleteIsShownWithoutTheDeletePermission()
    {
        $this->loginAsManager([]);
        $this->assertFalse(OA_Permission::hasPermission(OA_PERM_MANAGER_DELETE));
        $this->assertIdentical(
            $this->getTools(static fn() => addTrackerPageTools(1, 2, [])),
            ['iconTrackerDuplicate', 'iconTrackerMove', 'iconDelete'],
        );

        $this->loginAsManager([OA_PERM_MANAGER_DELETE]);
        $this->assertIdentical(
            $this->getTools(static fn() => addTrackerPageTools(1, 2, [])),
            ['iconTrackerDuplicate', 'iconTrackerMove', 'iconDelete'],
        );
    }

    public function testBannerToolsAreHiddenFromAdvertisers()
    {
        $addTools = static fn() => addBannerPageTools(1, 2, 3, [], [], ['clientid' => 1, 'campaignid' => 2, 'bannerid' => 3]);

        $clientId = DataGenerator::generateOne('clients', true);
        $this->login(OA_Dal::staticGetDO('clients', $clientId)->account_id, [OA_PERM_BANNER_EDIT]);
        $this->assertIdentical($this->getTools($addTools), []);

        $this->loginAsManager([]);
        $this->assertIdentical($this->getTools($addTools), ['iconBannerDuplicate', 'iconBannerMove']);

        $this->loginAsManager([OA_PERM_MANAGER_DELETE]);
        $this->assertIdentical($this->getTools($addTools), ['iconBannerDuplicate', 'iconBannerMove', 'iconDelete']);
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
