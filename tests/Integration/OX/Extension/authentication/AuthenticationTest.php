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

namespace RV\Tests\Integration\OX\Extension\authentication;

use Language_Loader;
use MDB2;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OA_Auth;
use OA_DB;
use OA_DB_AdvisoryLock;
use OA_Dal;
use PEAR_Error;
use RV\Manager\PasswordManager;
use DataGenerator;
use DataObjects_Users;
use OA_Dll_User;
use OA_Dll_UserInfo;

require_once MAX_PATH . '/lib/OA/DB/AdvisoryLock.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
require_once MAX_PATH . '/lib/OA/Dll/User.php';
/**
 * A class for testing the Plugins_Authentication class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('plg')]
class AuthenticationTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    /**
     * @var Plugins_Authentication
     */
    public $oPlugin;

    protected function setUp(): void
    {
        $this->oPlugin = OA_Auth::staticGetAuthPlugin();
    }

    public function testSuppliedCredentials(): void
    {
        $ret = $this->oPlugin->suppliedCredentials();
        $this->assertFalse((bool) $ret);

        $_POST['username'] = 'boo';
        $_POST['password'] = 'foo';
        $ret = $this->oPlugin->suppliedCredentials();
        $this->assertTrue((bool) $ret);
    }

    public function testChangeEmail(): void
    {
        /** @var DataObjects_Users $doUsers */
        $doUsers = OA_Dal::factoryDO('users');

        $this->assertInstanceOf(PEAR_Error::class, $this->oPlugin->changeEmail($doUsers, 'invalid @ email'));
        $this->assertNotInstanceOf(PEAR_Error::class, $this->oPlugin->changeEmail($doUsers, 'valid@example.com'));
    }

    public function testAuthenticateUser(): void
    {
        $username = 'boo';
        $password = 'foo';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = $username;
        $doUsers->password = PasswordManager::getPasswordHash($password);
        DataGenerator::generateOne($doUsers);

        $_POST['username'] = $username;
        $_POST['password'] = $password;
        $_COOKIE['sessionID'] = $_POST['oa_cookiecheck'] = 'baz';
        $ret = $this->oPlugin->authenticateUser();
        $this->assertInstanceOf(DataObjects_Users::class, $ret);
        $this->assertEquals($doUsers->username, $username);

        $_POST['password'] = $password . random_int(0, mt_getrandmax());
        $ret = $this->oPlugin->authenticateUser();
        $this->assertFalse((bool) $ret);
    }

    public function testAuthenticateUserWithWhitespace(): void
    {
        $post = $_POST;
        $cookie = $_COOKIE;
        $username = 'whitespace-user';
        $password = ' password with spaces ';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = $username;
        $doUsers->password = PasswordManager::getPasswordHash($password);
        DataGenerator::generateOne($doUsers);

        $_POST['username'] = " \t{$username}\n ";
        $_POST['password'] = $password;
        $_COOKIE['sessionID'] = $_POST['oa_cookiecheck'] = 'whitespace-test';
        $credentials = $this->oPlugin->_getCredentials();
        $this->assertSame($credentials['username'], $username);
        $this->assertSame($credentials['password'], $password);
        $user = $this->oPlugin->authenticateUser();
        $this->assertInstanceOf(DataObjects_Users::class, $user);
        if ($user) {
            $this->assertSame($user->username, $username);
        }

        $_POST['password'] = trim($password);
        $this->assertFalse((bool) $this->oPlugin->authenticateUser());

        $_POST = $post;
        $_COOKIE = $cookie;
    }

    public function testRateLimit(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'limited-user';
        $doUsers->password = PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        try {
            $this->assertFalse($this->oPlugin->checkPassword('limited-user', 'wrong'));
            $this->assertFalse($this->oPlugin->isRateLimited());
            $this->assertSame('foo', $this->oPlugin->getFailureMessage('foo'));

            // Refused at once, even with the right password
            $start = microtime(true);
            $this->assertFalse($this->oPlugin->checkPassword('Limited-User', 'right'));
            $this->assertLessThan(0.9, microtime(true) - $start);
            $this->assertTrue($this->oPlugin->isRateLimited());
            $this->assertSame($GLOBALS['strTooManyLoginAttempts'], $this->oPlugin->getFailureMessage('foo'));

            $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 0;
            $this->assertInstanceOf(DataObjects_Users::class, $this->oPlugin->checkPassword('limited-user', 'right'));
            $this->assertFalse($this->oPlugin->isRateLimited());
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    /**
     * Databases might ignore what follows some characters, and find the user
     */
    public function testRateLimitIsNotAvoidedWithOtherUsernames(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'other-user';
        $doUsers->password = PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        try {
            $this->assertFalse($this->oPlugin->checkPassword('other-user', 'wrong'));

            foreach (["other-user\0foo", "other-user\xfffoo", "other-user\u{A0}"] as $username) {
                $this->assertFalse($this->oPlugin->checkPassword($username, 'right'), json_encode($username, JSON_INVALID_UTF8_SUBSTITUTE));
            }
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    /**
     * Blocked users must not wait for the other attempts with their username
     */
    public function testRateLimitWithAnotherAttemptInProgress(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'busy-user';
        $doUsers->password = PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        $oOtherLock = $this->getLockOfAnotherConnection();

        try {
            $this->assertFalse($this->oPlugin->checkPassword('busy-user', 'wrong'));
            $this->assertFalse($this->oPlugin->checkPassword('busy-user', 'right'));
            $this->assertTrue($oOtherLock->get('auth.' . md5('busy-user')));

            $start = microtime(true);
            $this->assertFalse($this->oPlugin->checkPassword('busy-user', 'right'));
            $this->assertLessThan(0.9, microtime(true) - $start);
            $this->assertTrue($this->oPlugin->isRateLimited());

            // It doesn't release the lock of the other one
            $this->assertFalse(OA_DB_AdvisoryLock::factory()->get('auth.' . md5('busy-user')));
        } finally {
            $oOtherLock->oDbh->disconnect();
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    /**
     * An attack on an account makes its user wait, but doesn't lock them out
     */
    public function testWaitsForAnotherAttemptInProgress(): void
    {
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'patient-user';
        $doUsers->password = PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        $oOtherLock = $this->getLockOfAnotherConnection();

        try {
            $this->assertTrue($oOtherLock->get('auth.' . md5('patient-user')));
            $this->seedRandomNumbers(false);

            $start = microtime(true);
            $this->assertInstanceOf(DataObjects_Users::class, $this->oPlugin->checkPassword('patient-user', 'right'));
            $this->assertGreaterThan(3.9, microtime(true) - $start);
            $this->assertFalse($this->oPlugin->isRateLimited());
        } finally {
            mt_srand();
            $oOtherLock->oDbh->disconnect();
        }
    }

    public function testCleansUpOldAttempts(): void
    {
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'lucky-user';
        $doUsers->password = PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        $doLoginAttempts = OA_Dal::factoryDO('login_attempts');
        $doLoginAttempts->username_hash = 'old';
        $doLoginAttempts->ip = '2.2.2.2';
        $doLoginAttempts->success = 0;
        $doLoginAttempts->attempted = '2000-01-01 00:00:00';
        $oldAttemptId = DataGenerator::generateOne($doLoginAttempts);

        try {
            $this->seedRandomNumbers(false);
            $this->assertInstanceOf(DataObjects_Users::class, $this->oPlugin->checkPassword('lucky-user', 'right'));
            $this->assertNotFalse(OA_Dal::staticGetDO('login_attempts', $oldAttemptId));

            $this->seedRandomNumbers(true);
            $this->assertInstanceOf(DataObjects_Users::class, $this->oPlugin->checkPassword('lucky-user', 'right'));
            $this->assertFalse(OA_Dal::staticGetDO('login_attempts', $oldAttemptId));
        } finally {
            mt_srand();
        }
    }

    /**
     * The command line upgrade has no IP address that a blocked administrator
     * could be recognised by
     */
    public function testNoRateLimitOnTheCommandLine(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        foreach (['cli-user', 'cli-blocked-user'] as $username) {
            $doUsers = OA_Dal::factoryDO('users');
            $doUsers->username = $username;
            $doUsers->password = PasswordManager::getPasswordHash('right');
            DataGenerator::generateOne($doUsers);
        }

        try {
            $this->assertFalse($this->oPlugin->checkPassword('cli-blocked-user', 'wrong'));
            $this->assertFalse($this->oPlugin->checkPassword('cli-blocked-user', 'right'));
            $this->assertTrue($this->oPlugin->isRateLimited());

            unset($_SERVER['REMOTE_ADDR']);
            $this->assertInstanceOf(DataObjects_Users::class, $this->oPlugin->checkPassword('cli-blocked-user', 'right'));
            $this->assertFalse($this->oPlugin->isRateLimited());

            // What happens there doesn't change the limits of the others
            $this->assertFalse($this->oPlugin->checkPassword('cli-user', 'wrong'));
            $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
            $this->assertInstanceOf(DataObjects_Users::class, $this->oPlugin->checkPassword('cli-user', 'right'));
            $this->assertFalse($this->oPlugin->checkPassword('cli-blocked-user', 'right'));
            $this->assertTrue($this->oPlugin->isRateLimited());
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    public function testdllValidation(): void
    {
        $dllUserMock = $this->createPartialMock(OA_Dll_User::class, ['raiseError']);
        $dllUserMock->expects($this->exactly(3))->method('raiseError')->willReturn(true);

        $oUserInfo = new OA_Dll_UserInfo();

        // Test with nothing set
        $this->assertFalse((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));

        // Test with username set, no password: welcome email
        $oUserInfo->username = 'foobar';
        $this->assertTrue((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertNull($oUserInfo->password);

        // Test with username and password too short
        $oUserInfo->password = 'pwd';
        $this->assertFalse((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));

        // Test with username and password set
        $oUserInfo->password = 'pwdpwdpwdpwd';
        $this->assertTrue((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertTrue(PasswordManager::verifyPassword('pwdpwdpwdpwd', $oUserInfo->password));

        // Test edit
        $oUserInfo = new OA_Dll_UserInfo();
        $oUserInfo->userId = 1;
        $this->assertTrue((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertNull($oUserInfo->password);

        // Test edit with password too short
        $oUserInfo->password = 'pwd2';
        $this->assertFalse((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));

        // Test edit with new password
        $oUserInfo->password = 'pwd2pwd2pwd2';
        $this->assertTrue((bool) $this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertTrue(PasswordManager::verifyPassword('pwd2pwd2pwd2', $oUserInfo->password));
    }

    /**
     * A lock that works as if it were used by another request
     */
    private function getLockOfAnotherConnection(): OA_DB_AdvisoryLock
    {
        $aDsn = MDB2::parseDSN(OA_DB::getDsn());
        $aDsn['new_link'] = true;
        $oSecondDbh = MDB2::factory($aDsn, ['persistent' => false]);
        $oSecondDbh->loadModule('Extended');

        $oLock = OA_DB_AdvisoryLock::factory();
        $oLock->oDbh = $oSecondDbh;

        return $oLock;
    }

    /**
     * Makes the next checkPassword() call wait for about a second, and clean
     * up the old attempts or not. It decides about both at random.
     */
    private function seedRandomNumbers(bool $cleanUp): void
    {
        $seed = 0;

        do {
            mt_srand(++$seed);
        } while (mt_rand(1000, 5000) > 1100 || $cleanUp !== (mt_rand(1, 100) == 42));

        mt_srand($seed);
    }
}
