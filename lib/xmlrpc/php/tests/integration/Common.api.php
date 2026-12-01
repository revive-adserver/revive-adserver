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

// The API version under test (1 or 2) must be defined by the test file before including this one
if (!defined('TEST_API_VERSION')) {
    die('TEST_API_VERSION must be defined');
}

// Initialise and load the base class of the client for the API version, avoiding double includes
$apiClient = 2 === TEST_API_VERSION ? 'openx-api-v2-xmlrpc.inc.php' : 'openads-api-xmlrpc.inc.php';
$api = file_get_contents(MAX_PATH . '/lib/xmlrpc/php/' . $apiClient);
$api = preg_replace('/^.*(class OA_Api_Xmlrpc[ \t\r\n]+\{)/s', '$1', $api);
$fp = fopen(MAX_PATH .'/var/cache/test_api_' . $apiClient, 'w');
fwrite($fp, '<'.'?php '.$api);
require_once(MAX_PATH .'/var/cache/test_api_' . $apiClient);

define('OA_INSTALLATION_STATUS', OA_INSTALLATION_STATUS_INSTALLED);

/**
 * A common class for testing the webservices API
 *
 * It features a very hack-ish but working way to run webservices without the need to
 * start a real instance
 *
 * @package    OpenX
 * @subpackage TestSuite
 * @author     Matteo Beccati <matteo.beccati@openx.org>
 */
class Test_OA_Api_XmlRpc extends UnitTestCase
{
    protected OA_API_Xmlrpc $oApi;
    protected int $agencyId;

    function __construct($createDefaultManager = true)
    {
        parent::__construct();

        $this->oApi = Test_OA_Api_XmlRpc::staticGetApi($createDefaultManager);
    }

    function staticGetApi($createDefaultManager = true)
    {
        $oApi = &$GLOBALS['_STATIC']['staticGetApi'];

        if (empty($oApi)) {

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
            $doUsers->username = 'admin_'.md5(uniqid('', true));
            $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash('secret');
            $doUsers->default_account_id = $createDefaultManager ? $managerAccountId : $adminAccountId;
            $userId = DataGenerator::generateOne($doUsers);

            $doAUA = OA_Dal::factoryDO('account_user_assoc');
            $doAUA->account_id = $adminAccountId;
            $doAUA->user_id    = $userId;
            DataGenerator::generateOne($doAUA);

            $oApi = new Mocked_OA_Api_Xmlrpc($doUsers->username, 'secret');
        }

        return $oApi;
    }
}

class Mocked_OA_Api_Xmlrpc extends OA_Api_Xmlrpc
{
    function __construct($username, $password)
    {
        parent::__construct('foo', 'bar', $username, $password);
    }

    function _getClient($service = null)
    {
        $oClient = Mocked_OA_Api_Xmlrpc::staticGetClient();
        $oClient->service = $service;
        return $oClient;
    }

    function staticGetClient()
    {
        $oClient = &$GLOBALS['_STATIC']['staticGetClient'];

        if (empty($oClient)) {
            $oClient = new Mocked_XML_RPC_Client();
        }

        return $oClient;
    }
}

class Mocked_XML_RPC_Client
{
    var $service;
    var $aServers = array();

    function send($msg)
    {
        // Only create the payload if it was not created previously
        if (empty($msg->payload)) {
            $msg->createPayload();
        }

        // Initialise XML_RPC_Server instances just once
        if (2 === TEST_API_VERSION) {
            // API v2 has a single endpoint
            $this->service = 'index.php';
            if (!isset($this->aServers[$this->service])) {
                // Copy the server files without the init.php include, as the test environment is already initialised
                $dir = MAX_PATH . '/var/cache/test_api_v2';
                if (!is_dir($dir)) {
                    mkdir($dir);
                }
                foreach (glob(MAX_PATH . '/www/api/v2/xmlrpc/*.php') as $source) {
                    $file = file_get_contents($source);
                    $file = str_replace("require_once '../../../../init.php';", '', $file);
                    // Don't service now
                    $file = str_replace('new XML_RPC_Server($dispatches, 1)', 'new XML_RPC_Server($dispatches, 0)', $file);
                    file_put_contents($dir . '/' . basename($source), $file);
                }
                require_once $dir . '/index.php';
                $this->aServers[$this->service] = new XML_RPC_Server($server->dmap, 0);
            }
        } elseif (!isset($this->aServers[$this->service])) {
            // Do not require the file as it is, because it would automatically service
            $file = file_get_contents(MAX_PATH . '/www/api/v1/xmlrpc/'.$this->service);
            // Strip init
            $file = str_replace("require_once '../../../../init.php';", '', $file);
            // Don't service now
            $file = preg_replace('#1,? +// *serviceNow#i', '0', $file);
            // Write modified file
            $fp = fopen(MAX_PATH .'/var/cache/test_api_'.$this->service, 'w');
            fwrite($fp, $file);
            // Require it
            require_once(MAX_PATH .'/var/cache/test_api_'.$this->service);
            $this->aServers[$this->service] = new XML_RPC_Server($server->dmap, 0);
        }

        $GLOBALS['HTTP_RAW_POST_DATA'] = $msg->payload;
        $this->aServers[$this->service]->createServerPayload();
        unset($GLOBALS['HTTP_RAW_POST_DATA']);

        $GLOBALS['_STATIC']['staticGetClient'] = &$this;

        return $msg->parseResponse($this->aServers[$this->service]->server_payload);
    }
}

?>