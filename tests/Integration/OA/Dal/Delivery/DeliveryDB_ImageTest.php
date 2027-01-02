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

namespace RV\Tests\Integration\OA\Dal\Delivery;

use DataGenerator;
use OA_Dal;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Delivery/image.php';
require_once MAX_PATH . '/lib/OA/Dal/DataGenerator.php';
/**
 * A class for testing the image.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('dal')]
class DeliveryDB_ImageTest extends TestCase
{
    protected function setUp(): void
    {
        // Make sure we don't get a Status: header, but a HTTP/1.0 instead
        $GLOBALS['_MAX']['CONF']['delivery']['cgiForceStatusHeader'] = false;
        $_SERVER["SERVER_PROTOCOL"] = 'HTTP/1.0';

        MAX_Dal_Delivery_Include();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        DataGenerator::cleanUp();
    }

    public function testImageServeUTC(): void
    {
        $this->_testImageServe('UTC');
    }
    public function testImageServeCEST(): void
    {
        $this->_testImageServe('Europe/Berlin');
    }
    public function testImageServeEST(): void
    {
        $this->_testImageServe('America/New_York');
    }

    public function testImageGetContentType(): void
    {
        $this->assertEquals('image/jpeg', MAX_imageGetContentType('banner.jpg'));
        $this->assertEquals('image/jpeg', MAX_imageGetContentType('banner.JPEG'));
        $this->assertEquals('image/png', MAX_imageGetContentType('banner.png'));
        $this->assertEquals('image/gif', MAX_imageGetContentType('banner.gif'));
        $this->assertEquals('image/webp', MAX_imageGetContentType('banner.webp'));
        $this->assertEquals('image/avif', MAX_imageGetContentType('banner.avif'));
        $this->assertEquals('application/octet-stream', MAX_imageGetContentType('banner.mov'));
        $this->assertEquals('application/octet-stream', MAX_imageGetContentType('banner.svg'));
        $this->assertEquals('application/octet-stream', MAX_imageGetContentType('banner.html'));
        $this->assertEquals('application/octet-stream', MAX_imageGetContentType('banner'));
    }

    public function _testImageServe($timeZone)
    {
        OA_setTimeZone($timeZone);

        $fileName = 'tz_test.gif';

        $doImages = OA_Dal::factoryDO('images');
        $doImages->filename = $fileName;
        $doImages->contents = '';
        $this->assertTrue((bool) DataGenerator::generateOne($doImages));

        $now = time();
        $this->assertTrue($timeZone == 'UTC' || date('Z', $now), 'Time zone not correctly set');

        // Simulate delivery
        OA_setTimeZoneUTC();
        $aCreative = OA_Dal_Delivery_getCreative($fileName);
        $this->assertTrue((bool) $aCreative);

        // Serve with no If-Modified-Since header
        unset($GLOBALS['_HEADERS']);
        unset($_SERVER['HTTP_IF_MODIFIED_SINCE']);
        MAX_imageServe($aCreative, $fileName);
        $this->assertEquals(3, count($GLOBALS['_HEADERS']), 'Mismatching headers with ' . $timeZone);
        $this->assertMatchesRegularExpression('/^Last-Modified: /i', $GLOBALS['_HEADERS'][0]);
        $this->assertEquals('Content-Type: image/gif', $GLOBALS['_HEADERS'][1]);
        $this->assertEquals('X-Content-Type-Options: nosniff', $GLOBALS['_HEADERS'][2]);

        // 1-day old If-Modified-Since header
        unset($GLOBALS['_HEADERS']);
        $_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $now - 86400) . ' GMT';
        MAX_imageServe($aCreative, $fileName);
        $this->assertEquals(3, count($GLOBALS['_HEADERS']), 'Mismatching headers with ' . $timeZone);
        $this->assertMatchesRegularExpression('/^Last-Modified: /i', $GLOBALS['_HEADERS'][0]);
        $this->assertEquals('Content-Type: image/gif', $GLOBALS['_HEADERS'][1]);
        $this->assertEquals('X-Content-Type-Options: nosniff', $GLOBALS['_HEADERS'][2]);

        // 1-day future If-Modified-Since header
        unset($GLOBALS['_HEADERS']);
        $_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $now + 86400) . ' GMT';
        MAX_imageServe($aCreative, $fileName);
        $this->assertEquals(1, count($GLOBALS['_HEADERS']), 'Mismatching headers with ' . $timeZone);
        $this->assertMatchesRegularExpression('/^HTTP\/1.0 304/i', $GLOBALS['_HEADERS'][0]);

        // 1 minute ago If-Modified-Since header
        unset($GLOBALS['_HEADERS']);
        $_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $now - 60) . ' GMT';
        MAX_imageServe($aCreative, $fileName);
        $this->assertEquals(3, count($GLOBALS['_HEADERS']), 'Mismatching headers with ' . $timeZone);
        $this->assertMatchesRegularExpression('/^Last-Modified: /i', $GLOBALS['_HEADERS'][0]);
        $this->assertEquals('Content-Type: image/gif', $GLOBALS['_HEADERS'][1]);
        $this->assertEquals('X-Content-Type-Options: nosniff', $GLOBALS['_HEADERS'][2]);

        // 1 minute in future If-Modified-Since header
        unset($GLOBALS['_HEADERS']);
        $_SERVER['HTTP_IF_MODIFIED_SINCE'] = gmdate('D, d M Y H:i:s', $now + 60) . ' GMT';
        MAX_imageServe($aCreative, $fileName);
        $this->assertEquals(1, count($GLOBALS['_HEADERS']), 'Mismatching headers with ' . $timeZone);
        $this->assertMatchesRegularExpression('/^HTTP\/1.0 304/i', $GLOBALS['_HEADERS'][0]);
    }
}
