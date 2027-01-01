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

require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Auth.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';

use RV\Auth\AuthContext;

/**
 * A class for testing the OA_Auth class
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
class Test_OA_Auth extends UnitTestCase
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Tests that default authentication plugin is correctly created
     *
     */
    public function testStaticGetAuthPlugin()
    {
        $authInternal = OA_Auth::staticGetAuthPlugin('internal');
        $this->assertIsA($authInternal, 'Plugins_Authentication');
        $authInternal2 = OA_Auth::staticGetAuthPlugin('internal');
        $this->assertIdentical($authInternal, $authInternal2);

        $authDefault = OA_Auth::staticGetAuthPlugin();
        $this->assertIsA($authInternal, 'Plugins_Authentication');
    }

    public function testIsLoggedIn(): void
    {
        global $session;

        /** @var DataObjects_Users $doUser */
        $doUser = OA_Dal::factoryDO('users');

        // Not logged in
        $session['user'] = false;
        $this->assertFalse(OA_Auth::isLoggedIn());

        // Logged into the UI
        $session['user'] = new OA_Permission_User($doUser, true);
        $this->assertTrue(OA_Auth::isLoggedIn());
        $this->assertFalse(OA_Auth::isLoggedIn(AuthContext::API));

        // Logged into the API
        $session['user'] = new OA_Permission_User($doUser, true, AuthContext::API);
        $this->assertFalse(OA_Auth::isLoggedIn());
        $this->assertTrue(OA_Auth::isLoggedIn(AuthContext::API));

        // System process users use the UI context
        $session['user'] = new OA_Permission_SystemUser('maintenance');
        $this->assertTrue(OA_Auth::isLoggedIn());
        $this->assertFalse(OA_Auth::isLoggedIn(AuthContext::API));
    }

    public function testGetUntrustedProxyWarning()
    {
        $aServer = $_SERVER;
        $aSecurity = $GLOBALS['_MAX']['CONF']['security'];
        Language_Loader::load('default', 'en');

        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
        $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
        $this->assertNull(OA_Auth::getUntrustedProxyWarning());

        $_SERVER['HTTP_X_FORWARDED_FOR'] = '2.2.2.2';
        $this->assertPattern('/10\.0\.0\.1.*account-settings-debug\.php/', OA_Auth::getUntrustedProxyWarning());

        // Nothing depends on the IP address if there are no limits
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 0;
        $GLOBALS['_MAX']['CONF']['security']['loginIpMaxFailures'] = 0;
        $this->assertNull(OA_Auth::getUntrustedProxyWarning());

        $GLOBALS['_MAX']['CONF']['security'] = ['trustedProxies' => '10.0.0.0/8'] + $aSecurity;
        $this->assertNull(OA_Auth::getUntrustedProxyWarning());

        $_SERVER = $aServer;
        $GLOBALS['_MAX']['CONF']['security'] = $aSecurity;
    }

    /**
     * Only administrators can set the proxy, and have to know its address
     */
    public function testQueueUntrustedProxyWarning()
    {
        global $session;

        $aServer = $_SERVER;
        $aSession = $session;
        Language_Loader::load('default', 'en');

        /** @var DataObjects_Users $doUser */
        $doUser = OA_Dal::factoryDO('users');
        $session['user'] = new OA_Permission_User($doUser, true);
        $session['messageQueue'] = [];
        $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '2.2.2.2';

        try {
            $session['user']->aUser['is_admin'] = false;
            OA_Auth::checkAndQueueUntrustedProxyWarning();
            $this->assertIdentical([], $session['messageQueue']);

            $session['user']->aUser['is_admin'] = true;
            OA_Auth::checkAndQueueUntrustedProxyWarning();
            $this->assertIdentical(['warning'], array_column($session['messageQueue'], 'type'));
            $this->assertPattern('/10\.0\.0\.1/', $session['messageQueue'][0]['text']);

            unset($_SERVER['HTTP_X_FORWARDED_FOR']);
            OA_Auth::checkAndQueueUntrustedProxyWarning();
            $this->assertIdentical(1, count($session['messageQueue']));
        } finally {
            $_SERVER = $aServer;
            $session = $aSession;
        }
    }
}
