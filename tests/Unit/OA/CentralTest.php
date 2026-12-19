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
use OA_Central;

require_once MAX_PATH . '/lib/OA/Central.php';
/**
 * A class for testing the OA_Central class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('cor')]
class CentralTest extends TestCase
{
    public function testBuildUrl(): void
    {
        $aConf = [
            'protocol' => 'http',
            'host' => 'www.example.com',
            'path' => '/foo',
            'httpPort' => 80,
            'httpsPort' => 443,
        ];

        $this->assertEquals('http://www.example.com/foo', OA_Central::buildUrl($aConf));

        $aConf['httpPort'] = 8080;
        $this->assertEquals('http://www.example.com:8080/foo', OA_Central::buildUrl($aConf));

        $aConf['protocol'] = 'https';
        $this->assertEquals('https://www.example.com/foo', OA_Central::buildUrl($aConf));

        $aConf['httpsPort'] = 4443;
        $this->assertEquals('https://www.example.com:4443/foo', OA_Central::buildUrl($aConf));

        $aConf['protocol'] = 'http';
        $aConf['port'] = 80;
        $this->assertEquals('http://www.example.com/foo', OA_Central::buildUrl($aConf));

        $aConf['protocol'] = 'https';
        $aConf['port'] = 443;
        $this->assertEquals('https://www.example.com/foo', OA_Central::buildUrl($aConf));

        $aConf['protocol'] = 'http';
        $aConf['port'] = 81;
        $this->assertEquals('http://www.example.com:81/foo', OA_Central::buildUrl($aConf));

        $aConf['path1'] = '/bar';
        $this->assertEquals('http://www.example.com:81/bar', OA_Central::buildUrl($aConf, 'path1'));
    }

    public function testGetXmlRpcClient(): void
    {
        $aConf = [
            'protocol' => 'https',
            'host' => 'www.example.com',
            'path' => '/foo',
            'httpPort' => 80,
            'httpsPort' => 443,
        ];

        // canUseSSL() is private and static: the client uses SSL only when available
        $oClient = OA_Central::getXmlRpcClient($aConf);
        $this->assertTrue((bool) $oClient->protocol);
        $this->assertTrue((bool) $oClient->port);
    }
}
