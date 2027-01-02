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

use Config;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/init-delivery-parse.php';
/**
 * A class for testing the OA_ConfParse class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('cor')]
class ConfParseTest extends TestCase
{
    /**
     * A method to test the getConfigVersion() method.
     */
    public function test_parseDeliveryIniFile(): void
    {
        $host = OX_getHostName();

        copy(MAX_PATH . '/lib/OA/tests/data/test.demo.conf.php', MAX_PATH . '/var/' . $host . '.test.demo.conf.php');
        copy(MAX_PATH . '/lib/OA/tests/data/test.real.conf.php', MAX_PATH . '/var/test.real.conf.php');

        $result = parseDeliveryIniFile('', 'test.demo');

        $this->assertIsArray($result);
        $this->assertTrue(isset($result['database']));
        $this->assertEquals('demo_user', $result['database']['username']);
        $this->assertEquals('demo_pass', $result['database']['password']);
        $this->assertEquals('demo_name', $result['database']['name']);
        $this->assertTrue(isset($result['real']));
        $this->assertEquals('val1', $result['real']['key1']);
        $this->assertEquals('val2', $result['real']['key2']);

        @unlink(MAX_PATH . '/var/' . $host . '.test.demo.conf.php');
        @unlink(MAX_PATH . '/var/test.real.conf.php');
    }

    public function test_OX_getHostName(): void
    {
        $aServer = $_SERVER;

        $aTests = [
            // [HTTP_HOST, SERVER_NAME, expected]
            ['www.example.com', 'server.example.com', 'www.example.com'],
            ['www.example.com:8080', null, 'www.example.com'],
            ['Revive-Main_1', null, 'Revive-Main_1'],
            ['127.0.0.1:80', null, '127.0.0.1'],
            ['example.com.', null, 'example.com'],
            ['example.com.:8080', null, 'example.com'],
            ['example.com..', 'server.example.com.', 'server.example.com'],
            ['../../www/admin/test', 'server.example.com', 'server.example.com'],
            ['..', 'server.example.com', 'server.example.com'],
            ['a..b', 'server.example.com', 'server.example.com'],
            ['.example.com', 'server.example.com', 'server.example.com'],
            ['a/b', null, ''],
            ['a\\b', null, ''],
            ["example.com\n", null, ''],
            ["example.com\0.php", null, ''],
            [null, 'server.example.com:8080', 'server.example.com'],
            [null, '../x', ''],
            [null, null, ''],
        ];

        foreach ($aTests as [$httpHost, $serverName, $expected]) {
            unset($_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME']);

            if (null !== $httpHost) {
                $_SERVER['HTTP_HOST'] = $httpHost;
            }
            if (null !== $serverName) {
                $_SERVER['SERVER_NAME'] = $serverName;
            }

            $this->assertSame($expected, OX_getHostName(), var_export($httpHost, true) . ' / ' . var_export($serverName, true) . ': %s');
        }

        $_SERVER = $aServer;
    }

    public function test_OX_getHostNameWithPort(): void
    {
        $aServer = $_SERVER;

        $aTests = [
            // [HTTP_HOST, SERVER_NAME, expected]
            ['www.example.com', 'server.example.com', 'www.example.com'],
            ['www.example.com:8080', null, 'www.example.com:8080'],
            ['example.com.', null, 'example.com'],
            ['example.com.:8080', null, 'example.com:8080'],
            ['[::1]:8080', null, '[::1]:8080'],
            [null, 'server.example.com.', 'server.example.com'],
            [null, null, ''],
        ];

        foreach ($aTests as [$httpHost, $serverName, $expected]) {
            unset($_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME']);

            if (null !== $httpHost) {
                $_SERVER['HTTP_HOST'] = $httpHost;
            }
            if (null !== $serverName) {
                $_SERVER['SERVER_NAME'] = $serverName;
            }

            $this->assertSame($expected, OX_getHostNameWithPort(), var_export($httpHost, true) . ' / ' . var_export($serverName, true));
        }

        $_SERVER = $aServer;
    }

    /**
     * test to ensure that special characters
     * are written and read correctly
     * IniCommented config class should quote all special chars
     * except backslash and single quote
     *
     * note: parse_ini_file() will break array on double quote
     *
     */
    public function test_iniFile(): void
    {
        $test = array_map(chr(...), range(0, 255));
        $test[] = '${var}';
        $test[] = '${{';
        $test[] = 'à'; // U+00E0 Latin Small Letter A with Grave
        $test[] = 'ァ'; // U+30A1 Katakana Letter Small A

        foreach (['IniFile', 'IniCommented'] as $container) {
            foreach ($test as $k => $string) {
                $aIni = [];
                $aIni['test1'][$k] = 'test' . $string;
                $aIni['test2'][$k] = $string . 'test';
                $aIni['test3'][$k] = 'te' . $string . 'st';
                $aIni['test4'][$k] = 'te\\' . $string . 'st';
                $ini = MAX_PATH . '/var/test_' . $k . '.ini';
                $oConfig = new Config();
                $oConfig->parseConfig($aIni, 'phpArray');
                $this->assertTrue((bool) $oConfig->writeConfig($ini, $container));

                $aResult = @parse_ini_file($ini, true);

                $this->assertEquals($aIni, $aResult, str_replace('%', '%%', "ERROR {$container}: {$k} => {$string}"));
                @unlink($ini);
            }
        }
    }
}
