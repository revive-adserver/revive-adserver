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
use RV\Manager\PasswordManager;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/Dal.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';

require_once 'XML/RPC.php';

// Include the info-object files
require_once MAX_PATH . '/lib/OA/Dll/AdvertiserInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/AgencyInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/BannerInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/CampaignInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/PublisherInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/UserInfo.php';
require_once MAX_PATH . '/lib/OA/Dll/ZoneInfo.php';

/**
 * A base class for testing the webservices API, calling the API servers
 * through the PHP client without the need to start a real instance.
 *
 * The clients for API v1 and v2 declare the same class, OA_Api_Xmlrpc, so
 * the concrete test classes, one for each version, must run their tests in
 * separate processes: the client is only loaded there, in setUp().
 */
abstract class ApiTestCase extends TestCase
{
    /**
     * The API version under test, 1 or 2
     */
    protected const API_VERSION = 0;

    protected MockedApi $oApi;

    protected ?int $agencyId = null;

    protected function setUp(): void
    {
        self::loadClient(static::API_VERSION);
        if (!defined('OA_INSTALLATION_STATUS')) {
            define('OA_INSTALLATION_STATUS', OA_INSTALLATION_STATUS_INSTALLED);
        }

        $this->oApi = $this->createApi($this->createDefaultManager());
    }

    /**
     * Whether the API user's default account is a new manager rather than
     * the admin account
     */
    protected function createDefaultManager(): bool
    {
        return true;
    }

    /**
     * Calls the API expecting it to fail: the client triggers an
     * E_USER_ERROR with the fault, then returns false or null.
     */
    protected function assertApiFault(callable $call, string $message = ''): void
    {
        $aErrors = [];
        set_error_handler(function (int $errno, string $errstr) use (&$aErrors): bool {
            $aErrors[] = $errstr;

            return true;
        }, E_USER_ERROR);

        try {
            $result = $call();
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $aErrors, 'The API call did not fail');
        $this->assertStringContainsString($message, $aErrors[0]);
        $this->assertFalse((bool) $result);
    }

    /**
     * Loads the client for the API version, without the requires it starts
     * with, as the test environment provides them
     */
    private static function loadClient(int $version): void
    {
        $apiClient = 2 === $version ? 'openx-api-v2-xmlrpc.inc.php' : 'openads-api-xmlrpc.inc.php';
        $file = MAX_PATH . '/var/cache/test_api_' . $apiClient;
        $api = file_get_contents(MAX_PATH . '/lib/xmlrpc/php/' . $apiClient);
        $api = preg_replace('/^.*(class OA_Api_Xmlrpc[ \t\r\n]+\{)/s', '$1', $api);
        file_put_contents($file, '<' . '?php ' . $api);
        require_once $file;
    }

    private function createApi(bool $createDefaultManager): MockedApi
    {
        $doAccounts = OA_Dal::factoryDO('accounts');
        $doAccounts->account_type = OA_ACCOUNT_ADMIN;
        $adminAccountId = DataGenerator::generateOne($doAccounts);

        if ($createDefaultManager) {
            $doAgency = OA_Dal::factoryDO('agency');
            $doAgency->name = 'Default Manager';
            $this->agencyId = DataGenerator::generateOne($doAgency);
            $doAgency = OA_Dal::staticGetDO('agency', $this->agencyId);
            $managerAccountId = $doAgency->account_id;
        }

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'admin_' . md5(uniqid('', true));
        $doUsers->password = PasswordManager::getPasswordHash('secret');
        $doUsers->default_account_id = $createDefaultManager ? $managerAccountId : $adminAccountId;
        $userId = DataGenerator::generateOne($doUsers);

        $doAUA = OA_Dal::factoryDO('account_user_assoc');
        $doAUA->account_id = $adminAccountId;
        $doAUA->user_id = $userId;
        DataGenerator::generateOne($doAUA);

        return new MockedApi($doUsers->username, 'secret', new MockedClient(static::API_VERSION));
    }
}
