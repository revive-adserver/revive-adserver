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
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RV\Tests\TestCase;
use DataGenerator;
use Language_Loader;
use OA_Auth;
use OA_Dal;
use RV\Manager\PasswordManager;

require_once MAX_PATH . '/lib/OA/Auth.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';
/**
 * A class for testing the login with the OA_Auth class
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('plg')]
class AuthTest extends TestCase
{
    /**
     * In a separate process, as OA_Auth keeps the authentication plugin
     */
    #[RunInSeparateProcess]
    public function testLoginTellsWhyItFailed(): void
    {
        Language_Loader::load('default', 'en');

        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['authentication']['type'] = 'authentication:testAuthentication:throwing';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'test-user';
        $doUsers->password = PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        $this->assertSame($GLOBALS['strUsernameOrPasswordWrong'], $this->getLoginFailure('test-user', 'wrong'));
        $this->assertNotSame(429, http_response_code());

        $this->assertSame($GLOBALS['strTooManyLoginAttempts'], $this->getLoginFailure('test-user', 'right'));
        $this->assertSame(429, http_response_code());
    }

    /**
     * @return string|null The message shown with the login screen, null after a successful login
     */
    private function getLoginFailure(string $username, string $password): ?string
    {
        $_COOKIE['sessionID'] = 'test-session';
        $_POST = ['username' => $username, 'password' => $password, 'oa_cookiecheck' => 'test-session'];

        try {
            OA_Auth::login(fn() => false);
        } catch (\RuntimeException $e) {
            return $e->getMessage();
        }

        return null;
    }
}
