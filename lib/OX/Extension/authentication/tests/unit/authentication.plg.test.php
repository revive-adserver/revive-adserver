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
require_once MAX_PATH . '/lib/OA/Dll/User.php';

Language_Loader::load();


/**
 * A class for testing the Plugins_Authentication class.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
class Test_Authentication extends UnitTestCase
{
    /**
     * @var Plugins_Authentication
     */
    public $oPlugin;

    public function __construct()
    {
        parent::__construct();
    }

    public function setUp()
    {
        $this->oPlugin = OA_Auth::staticGetAuthPlugin();
    }

    public function testSuppliedCredentials()
    {
        $ret = $this->oPlugin->suppliedCredentials();
        $this->assertFalse($ret);

        $_POST['username'] = 'boo';
        $_POST['password'] = 'foo';
        $ret = $this->oPlugin->suppliedCredentials();
        $this->assertTrue($ret);
    }

    public function testChangeEmail()
    {
        /** @var DataObjects_Users $doUsers */
        $doUsers = OA_Dal::factoryDO('users');

        $this->assertIsA($this->oPlugin->changeEmail($doUsers, 'invalid @ email'), 'PEAR_Error');
        $this->assertNotA($this->oPlugin->changeEmail($doUsers, 'valid@example.com'), 'PEAR_Error');
    }

    public function testAuthenticateUser()
    {
        $username = 'boo';
        $password = 'foo';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = $username;
        $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash($password);
        DataGenerator::generateOne($doUsers);

        $_POST['username'] = $username;
        $_POST['password'] = $password;
        $_COOKIE['sessionID'] = $_POST['oa_cookiecheck'] = 'baz';
        $ret = $this->oPlugin->authenticateUser();
        $this->assertIsA($ret, 'DataObjects_Users');
        $this->assertEqual($doUsers->username, $username);

        $_POST['password'] = $password . rand();
        $ret = $this->oPlugin->authenticateUser();
        $this->assertFalse($ret);
    }

    public function testAuthenticateUserWithWhitespace()
    {
        $post = $_POST;
        $cookie = $_COOKIE;
        $username = 'whitespace-user';
        $password = ' password with spaces ';

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = $username;
        $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash($password);
        DataGenerator::generateOne($doUsers);

        $_POST['username'] = " \t{$username}\n ";
        $_POST['password'] = $password;
        $_COOKIE['sessionID'] = $_POST['oa_cookiecheck'] = 'whitespace-test';
        $credentials = $this->oPlugin->_getCredentials();
        $this->assertIdentical($credentials['username'], $username);
        $this->assertIdentical($credentials['password'], $password);
        $user = $this->oPlugin->authenticateUser();
        $this->assertIsA($user, 'DataObjects_Users');
        if ($user) {
            $this->assertIdentical($user->username, $username);
        }

        $_POST['password'] = trim($password);
        $this->assertFalse($this->oPlugin->authenticateUser());

        $_POST = $post;
        $_COOKIE = $cookie;
    }

    public function testRateLimit()
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'limited-user';
        $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        try {
            $this->assertFalse($this->oPlugin->checkPassword('limited-user', 'wrong'));
            $this->assertFalse($this->oPlugin->isRateLimited());
            $this->assertIdentical('foo', $this->oPlugin->getFailureMessage('foo'));

            // Refused at once, even with the right password
            $start = microtime(true);
            $this->assertFalse($this->oPlugin->checkPassword('Limited-User', 'right'));
            $this->assertTrue(microtime(true) - $start < 0.9);
            $this->assertTrue($this->oPlugin->isRateLimited());
            $this->assertIdentical($GLOBALS['strTooManyLoginAttempts'], $this->oPlugin->getFailureMessage('foo'));

            $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 0;
            $this->assertIsA($this->oPlugin->checkPassword('limited-user', 'right'), 'DataObjects_Users');
            $this->assertFalse($this->oPlugin->isRateLimited());
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    /**
     * Databases might ignore what follows some characters, and find the user
     */
    public function testRateLimitIsNotAvoidedWithOtherUsernames()
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'other-user';
        $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash('right');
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
    public function testRateLimitWithAnotherAttemptInProgress()
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        $doUsers = OA_Dal::factoryDO('users');
        $doUsers->username = 'busy-user';
        $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash('right');
        DataGenerator::generateOne($doUsers);

        $aDsn = MDB2::parseDSN(OA_DB::getDsn());
        $aDsn['new_link'] = true;
        $oSecondDbh = MDB2::factory($aDsn, ['persistent' => false]);
        $oSecondDbh->loadModule('Extended');
        $oOtherLock = OA_DB_AdvisoryLock::factory();
        $oOtherLock->oDbh = $oSecondDbh;

        try {
            $this->assertFalse($this->oPlugin->checkPassword('busy-user', 'wrong'));
            $this->assertFalse($this->oPlugin->checkPassword('busy-user', 'right'));
            $this->assertTrue($oOtherLock->get('auth.' . md5('busy-user')));

            $start = microtime(true);
            $this->assertFalse($this->oPlugin->checkPassword('busy-user', 'right'));
            $this->assertTrue(microtime(true) - $start < 0.9);
            $this->assertTrue($this->oPlugin->isRateLimited());

            // It doesn't release the lock of the other one
            $this->assertFalse(OA_DB_AdvisoryLock::factory()->get('auth.' . md5('busy-user')));
        } finally {
            $oSecondDbh->disconnect();
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    /**
     * The command line upgrade has no IP address that a blocked administrator
     * could be recognised by
     */
    public function testNoRateLimitOnTheCommandLine()
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $aServer = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
        $GLOBALS['_MAX']['CONF']['security']['loginUserMaxFailures'] = 1;

        foreach (['cli-user', 'cli-blocked-user'] as $username) {
            $doUsers = OA_Dal::factoryDO('users');
            $doUsers->username = $username;
            $doUsers->password = \RV\Manager\PasswordManager::getPasswordHash('right');
            DataGenerator::generateOne($doUsers);
        }

        try {
            $this->assertFalse($this->oPlugin->checkPassword('cli-blocked-user', 'wrong'));
            $this->assertFalse($this->oPlugin->checkPassword('cli-blocked-user', 'right'));
            $this->assertTrue($this->oPlugin->isRateLimited());

            unset($_SERVER['REMOTE_ADDR']);
            $this->assertIsA($this->oPlugin->checkPassword('cli-blocked-user', 'right'), 'DataObjects_Users');
            $this->assertFalse($this->oPlugin->isRateLimited());

            // What happens there doesn't change the limits of the others
            $this->assertFalse($this->oPlugin->checkPassword('cli-user', 'wrong'));
            $_SERVER['REMOTE_ADDR'] = '1.1.1.1';
            $this->assertIsA($this->oPlugin->checkPassword('cli-user', 'right'), 'DataObjects_Users');
            $this->assertFalse($this->oPlugin->checkPassword('cli-blocked-user', 'right'));
            $this->assertTrue($this->oPlugin->isRateLimited());
        } finally {
            $GLOBALS['_MAX']['CONF'] = $aConf;
            $_SERVER = $aServer;
        }
    }

    public function testdllValidation()
    {
        Mock::generatePartial(
            'OA_Dll_User',
            'PartialMockOA_Dll_User',
            ['raiseError'],
        );

        $dllUserMock = new PartialMockOA_Dll_User();
        $dllUserMock->setReturnValue('raiseError', true);
        $dllUserMock->expectCallCount('raiseError', 3);

        $oUserInfo = new OA_Dll_UserInfo();

        // Test with nothing set
        $this->assertFalse($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));

        // Test with username set, no password: welcome email
        $oUserInfo->username = 'foobar';
        $this->assertTrue($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertNull($oUserInfo->password);

        // Test with username and password too short
        $oUserInfo->password = 'pwd';
        $this->assertFalse($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));

        // Test with username and password set
        $oUserInfo->password = 'pwdpwdpwdpwd';
        $this->assertTrue($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertTrue(\RV\Manager\PasswordManager::verifyPassword('pwdpwdpwdpwd', $oUserInfo->password));

        // Test edit
        $oUserInfo = new OA_Dll_UserInfo();
        $oUserInfo->userId = 1;
        $this->assertTrue($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertNull($oUserInfo->password);

        // Test edit with password too short
        $oUserInfo->password = 'pwd2';
        $this->assertFalse($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));

        // Test edit with new password
        $oUserInfo->password = 'pwd2pwd2pwd2';
        $this->assertTrue($this->oPlugin->dllValidation($dllUserMock, $oUserInfo));
        $this->assertTrue(\RV\Manager\PasswordManager::verifyPassword('pwd2pwd2pwd2', $oUserInfo->password));

        $dllUserMock->tally();
    }
}
