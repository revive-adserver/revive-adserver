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

namespace RV\Tests\Unit\OA;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Auth;
use Plugins_Authentication;
use DataObjects_Users;
use Language_Loader;
use OA_Permission_User;
use OA_Permission_SystemUser;
use RV\Auth\AuthContext;

require_once MAX_PATH . '/lib/OA/Auth.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
require_once MAX_PATH . '/lib/max/Dal/DataObjects/Users.php';
/**
 * A class for testing the OA_Auth class
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('cor')]
class AuthTest extends TestCase
{
    /**
     * Tests that default authentication plugin is correctly created
     *
     */
    public function testStaticGetAuthPlugin(): void
    {
        $authInternal = OA_Auth::staticGetAuthPlugin('internal');
        $this->assertInstanceOf(Plugins_Authentication::class, $authInternal);
        $authInternal2 = OA_Auth::staticGetAuthPlugin('internal');
        $this->assertEquals($authInternal, $authInternal2);

        $authDefault = OA_Auth::staticGetAuthPlugin();
        $this->assertInstanceOf(Plugins_Authentication::class, $authInternal);
    }

    public function testIsLoggedIn(): void
    {
        global $session;

        // A stub: a real DataObject needs the database set up
        $doUser = $this->createStub(DataObjects_Users::class);
        $doUser->method('toArray')->willReturn(['user_id' => 1, 'default_account_id' => 1]);
        $doUser->method('hasUnsafePassword')->willReturn(false);

        // Not logged in
        $session['user'] = false;
        $this->assertFalse((bool) OA_Auth::isLoggedIn());

        // Logged into the UI
        $session['user'] = new OA_Permission_User($doUser, true);
        $this->assertTrue((bool) OA_Auth::isLoggedIn());
        $this->assertFalse((bool) OA_Auth::isLoggedIn(AuthContext::API));

        // Logged into the API
        $session['user'] = new OA_Permission_User($doUser, true, AuthContext::API);
        $this->assertFalse((bool) OA_Auth::isLoggedIn());
        $this->assertTrue((bool) OA_Auth::isLoggedIn(AuthContext::API));

        // System process users use the UI context
        $session['user'] = new OA_Permission_SystemUser('maintenance');
        $this->assertTrue((bool) OA_Auth::isLoggedIn());
        $this->assertFalse((bool) OA_Auth::isLoggedIn(AuthContext::API));
    }

    public function testGetUntrustedProxyWarning(): void
    {
        $aServer = $_SERVER;
        $aSecurity = $GLOBALS['_MAX']['CONF']['security'];
        Language_Loader::load('default', 'en');

        unset($_SERVER['HTTP_X_FORWARDED_FOR']);
        $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
        $this->assertNull(OA_Auth::getUntrustedProxyWarning());

        $_SERVER['HTTP_X_FORWARDED_FOR'] = '2.2.2.2';
        $this->assertMatchesRegularExpression('/10\.0\.0\.1.*account-settings-debug\.php/', OA_Auth::getUntrustedProxyWarning());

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
    public function testQueueUntrustedProxyWarning(): void
    {
        global $session;

        $aServer = $_SERVER;
        $aSession = $session;
        Language_Loader::load('default', 'en');

        // A stub: a real DataObject needs the database set up
        $doUser = $this->createStub(DataObjects_Users::class);
        $doUser->method('toArray')->willReturn(['user_id' => 1, 'default_account_id' => 1]);
        $doUser->method('hasUnsafePassword')->willReturn(false);
        $session['user'] = new OA_Permission_User($doUser, true);
        $session['messageQueue'] = [];
        $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '2.2.2.2';

        try {
            $session['user']->aUser['is_admin'] = false;
            OA_Auth::checkAndQueueUntrustedProxyWarning();
            $this->assertSame([], $session['messageQueue']);

            $session['user']->aUser['is_admin'] = true;
            OA_Auth::checkAndQueueUntrustedProxyWarning();
            $this->assertSame(['warning'], array_column($session['messageQueue'], 'type'));
            $this->assertMatchesRegularExpression('/10\.0\.0\.1/', $session['messageQueue'][0]['text']);

            unset($_SERVER['HTTP_X_FORWARDED_FOR']);
            OA_Auth::checkAndQueueUntrustedProxyWarning();
            $this->assertSame(1, count($session['messageQueue']));
        } finally {
            $_SERVER = $aServer;
            $session = $aSession;
        }
    }
}
