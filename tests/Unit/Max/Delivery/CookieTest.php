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

namespace RV\Tests\Unit\Max\Delivery;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Delivery/cookie.php';
/**
 * A class for testing the cookie.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class CookieTest extends TestCase
{
    /**
     * A method to test the MAX_cookieAdd() function.
     *
     * This function does not output cookies, instead it sets a global cookie array or ads to it if it exists
     *
     */
    public function test_MAX_cookieAdd(): void
    {
        //Unset the cookie cache array
        unset($GLOBALS['_MAX']['COOKIE']['CACHE']);

        // Set a test cookie
        MAX_cookieAdd('test', 'test');

        $this->assertIsArray($GLOBALS['_MAX']['COOKIE']['CACHE']['test']);
        $this->assertEquals('test', $GLOBALS['_MAX']['COOKIE']['CACHE']['test'][0]);
        $this->assertEquals(0, $GLOBALS['_MAX']['COOKIE']['CACHE']['test'][1]);

        unset($GLOBALS['_MAX']['COOKIE']['CACHE']);

        // Set a test cookie with an expiry time
        MAX_cookieAdd('test', 'test', 60);
        $this->assertIsArray($GLOBALS['_MAX']['COOKIE']['CACHE']['test']);
        $this->assertEquals('test', $GLOBALS['_MAX']['COOKIE']['CACHE']['test'][0]);
        $this->assertEquals(60, $GLOBALS['_MAX']['COOKIE']['CACHE']['test'][1]);
    }

    /**
     * This function shoud get the viewerID from the cookie value if present, otherwise it should
     * create a new viewerId
     *
     */
    public function test_MAX_cookieGetUniqueViewerID(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $privacyViewerId = '01000111010001000101000001010010';

        // Privacy mode ON
        $conf['privacy']['disableViewerId'] = true;

        // Test that the a value is not set if $create=false
        unset($_COOKIE[$conf['var']['viewerId']]);
        unset($GLOBALS['_MAX']['COOKIE']['newViewerId']);
        $this->assertFalse((bool) MAX_cookieGetUniqueViewerID(false));
        $this->assertFalse(isset($GLOBALS['_MAX']['COOKIE']['newViewerId']));

        // Test that a valid viewer ID is created if $create is set to true
        unset($_COOKIE[$conf['var']['viewerId']]);
        unset($GLOBALS['_MAX']['COOKIE']['newViewerId']);
        $viewerId = MAX_cookieGetUniqueViewerID(true);
        $this->assertEquals($viewerId, $privacyViewerId);
        $this->assertTrue((bool) $GLOBALS['_MAX']['COOKIE']['newViewerId'], true);

        // Test that an old viewer ID sent by the browser is replaced with the constant when privacy mode is on
        $_COOKIE[$conf['var']['viewerId']] = '00001111222233334444555566667777';
        unset($GLOBALS['_MAX']['COOKIE']['newViewerId']);
        $this->assertEquals(MAX_cookieGetUniqueViewerID(), $privacyViewerId);
        $this->assertFalse(isset($GLOBALS['_MAX']['COOKIE']['newViewerId']));

        // Privacy mode OFF
        $conf['privacy']['disableViewerId'] = false;

        // Test that the a value is not set if $create=false
        unset($_COOKIE[$conf['var']['viewerId']]);
        unset($GLOBALS['_MAX']['COOKIE']['newViewerId']);
        $this->assertFalse((bool) MAX_cookieGetUniqueViewerID(false));
        $this->assertFalse(isset($GLOBALS['_MAX']['COOKIE']['newViewerId']));

        // Test that a valid viewer ID is created if $create is set to true
        unset($_COOKIE[$conf['var']['viewerId']]);
        unset($GLOBALS['_MAX']['COOKIE']['newViewerId']);
        $viewerId = MAX_cookieGetUniqueViewerID(true);
        $this->assertIsString($viewerId);
        $this->assertTrue(strlen($viewerId) == 32);
        $this->assertTrue((bool) $GLOBALS['_MAX']['COOKIE']['newViewerId'], true);

        $_COOKIE[$conf['var']['viewerId']] = $viewerId;
        unset($GLOBALS['_MAX']['COOKIE']['newViewerId']);
        $this->assertEquals(MAX_cookieGetUniqueViewerID(), $viewerId);
        $this->assertFalse(isset($GLOBALS['_MAX']['COOKIE']['newViewerId']));
    }

    /**
     * This function should take a viewerID and set this in a cookie, and then send a header redirect
     * To self with the additional querystring parameter "ct=1" (cookieTest = 1) to indicate that a
     *
     */
    public function test_MAX_cookieSetViewerIdAndRedirect(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $conf['privacy']['disableViewerId'] = false;

        // Generate a clean viewerId
        unset($_COOKIE[$conf['var']['viewerId']]);
        $viewerId = MAX_cookieGetUniqueViewerID(true);

        // I know I've tested this elsewhere in the file, but sanity check that we have a valid viewerId
        $this->assertIsString($viewerId);
        $this->assertEquals(32, strlen($viewerId));

        // Ensure that calling MAX_cookieSetViewerIdAndRedirect($viewerId) sets and flushes the viewerId cookie and redirects
        unset($GLOBALS['_HEADERS']);
        $_SERVER['SERVER_PORT'] = 80;
        $_SERVER['SCRIPT_NAME'] = 'tests/index.php';
        $_SERVER['QUERY_STRING'] = 'test=1&toast=2';

        MAX_cookieSetViewerIdAndRedirect($viewerId);
        $this->assertEquals($_COOKIE[$conf['var']['viewerId']], $viewerId);
        // Ensure that the redirect header is set
        $this->assertIsString($GLOBALS['_HEADERS'][0]);
        $this->assertTrue((bool) preg_match('#^Location: http:\/\/.*' . $conf['var']['cookieTest'] . '=1.*$#', $GLOBALS['_HEADERS'][0]));
    }

    public function test_MAX_cookieFlush(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];

        // The cookieFlush function requires variables which are initialised in common.php
        MAX_commonInitVariables();

        // Test that a very long cookie is truncated to below the 2048 character limit.
        $_COOKIE[$conf['var']['blockAd']] = [];
        for ($i = 0; $i < 1000; $i++) {
            $_COOKIE[$conf['var']['blockAd']][$i] = time();
        }
        $_COOKIE['_' . $conf['var']['blockAd']][$i++] = time();
        MAX_cookieFlush();
        $this->assertTrue(strlen($_COOKIE[$conf['var']['blockAd']]) < 2048);
    }

    public function test_getTimeThirtyDaysFromNow(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_getTimeYearFromNow(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_getTimeYearAgo(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_MAX_cookieUnpackCapping(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_isBlockCookie(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_MAX_cookieGetCookielessViewerID(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    public function test_MAX_Delivery_cookie_setCapping(): void
    {
        $this->markTestIncomplete('Not implemented');
    }
}
