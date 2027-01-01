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

require_once MAX_PATH . '/lib/OA/Auth.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/max/language/Loader.php';

Language_Loader::load('default', 'en');

/**
 * A class for testing the login with the OA_Auth class. In its own file, as
 * OA_Auth keeps the authentication plugin.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
class Test_OA_Auth_Login extends UnitTestCase
{
    public function testLoginTellsWhyItFailed()
    {
        $GLOBALS['_MAX']['CONF']['pluginPaths']['plugins'] = '/lib/OA/tests/data/plugins/';
        $GLOBALS['_MAX']['CONF']['authentication']['type'] = 'authentication:testAuthentication:throwing';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'test-user';
        $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        $this->assertIdentical($this->getLoginFailure('test-user', 'wrong'), $GLOBALS['strUsernameOrPasswordWrong']);
        $this->assertNotIdentical(http_response_code(), 429);

        $this->assertIdentical($this->getLoginFailure('test-user', 'right'), $GLOBALS['strTooManyLoginAttempts']);
        $this->assertIdentical(http_response_code(), 429);

        DataGenerator::cleanUp(['users']);
        TestEnv::restoreConfig();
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
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }

        return null;
    }
}
