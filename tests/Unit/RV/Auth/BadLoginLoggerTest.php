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

namespace RV\Tests\Unit\RV\Auth;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RV\Auth\BadLoginLogger;

#[Group('util')]
class BadLoginLoggerTest extends TestCase
{
    private const PATH = MAX_PATH . '/var/testBadLogin.log';


    protected function setUp(): void
    {
        $this->_setBadLoginLogPath(self::PATH);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['SERVER_ADDR']);
        unset($_SERVER['HTTP_CLIENT_IP']);
        unset($_SERVER['HTTP_X_FORWARDED_FOR']);

        $this->_setBadLoginLogPath('');

        $this->_deleteBadLoginLogFileForTest();
    }

    public function _setBadLoginLogPath($path)
    {
        $GLOBALS['_MAX']['CONF']['security']['badLoginLogPath'] = $path;
    }

    private function _deleteBadLoginLogFileForTest()
    {
        @unlink(self::PATH);
    }

    private function _getBadLoginLogFileContent()
    {
        return file_get_contents(self::PATH);
    }

    public function test_badLogin_log(): void
    {
        // Will not log: no good headers, nor REMOTE_ADDR
        $_SERVER['HTTP_CLIENT_IP'] = 'foo';
        (new BadLoginLogger())->log();

        // Log REMOTE_ADDR
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        (new BadLoginLogger())->log();

        // Log HTTP_CLIENT_IP
        $_SERVER['HTTP_CLIENT_IP'] = '8.8.8.8';
        (new BadLoginLogger())->log();

        // Log REMOTE_ADDR as HTTP_CLIENT_IP is private
        $_SERVER['REMOTE_ADDR'] = '7.7.7.7';
        $_SERVER['HTTP_CLIENT_IP'] = '127.0.0.1';
        (new BadLoginLogger())->log();

        // Log REMOTE_ADDR: it's not private, so anyone could have sent the header
        $_SERVER['HTTP_CLIENT_IP'] = '9.9.9.9';
        (new BadLoginLogger())->log();

        // Log the address sent by a trusted proxy
        $GLOBALS['_MAX']['CONF']['security']['trustedProxies'] = '7.7.7.7';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '3.3.3.3,4.4.4.4';
        (new BadLoginLogger())->log();
        $GLOBALS['_MAX']['CONF']['security']['trustedProxies'] = '';

        // Log the leftmost non-private IP from HTTP_X_FORWARDED_FOR
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '192.168.0.1,1.1.1.1,2.2.2.2';
        (new BadLoginLogger())->log();

        $lines = explode("\n", $this->_getBadLoginLogFileContent());

        $this->assertMatchesRegularExpression('#^\d+: 127\.0\.0\.1$#', $lines[0]);
        $this->assertMatchesRegularExpression('#^\d+: 8\.8\.8\.8$#', $lines[1]);
        $this->assertMatchesRegularExpression('#^\d+: 7\.7\.7\.7$#', $lines[2]);
        $this->assertMatchesRegularExpression('#^\d+: 7\.7\.7\.7$#', $lines[3]);
        $this->assertMatchesRegularExpression('#^\d+: 4\.4\.4\.4$#', $lines[4]);
        $this->assertMatchesRegularExpression('#^\d+: 1\.1\.1\.1$#', $lines[5]);
    }
}
