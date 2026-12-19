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

require_once MAX_PATH . '/lib/max/Delivery/querystring.php';
/**
 * A class for testing the ad.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class QuerystringTest extends TestCase
{
    /** TODO: test breaking on zoneid assert, chris to check function
     *
     * Populate variables from a specially encoded string.  This is used because
     * in a click URL, a parameter could possibly be another URL.
     *
     * The resulting values are set into the $_GET, and $_REQUEST globals
     */
    public function test_MAX_querystringConvertParams(): void
    {
        $tmpGet = $_GET;
        $tmpPost = $_POST;
        $tmpCookie = $_COOKIE;
        $tmpRequest = $_REQUEST;

        $zoneid = 123;
        $campaignid = 456;
        $bannerid = 789;
        $loc = "http://www.example.com/page.html?name1=value1&name2=value2";
        $referer = "http://www.example.com/referer.php?name3=value3&name4=value4";
        $dest = "http://www.example.com/landing.php?name5=value5&nam._e6=v.__[]alue6";

        $_COOKIE = [];
        $_GET = [];
        $_POST = [];
        $_REQUEST = [];
        $_SERVER['QUERY_STRING'] = "zoneid={$zoneid}&campaignid={$campaignid}&bannerid={$bannerid}&loc=" . urlencode($loc) . '&referer=' . urlencode($referer) . '&maxdest=' . $dest;
        MAX_querystringConvertParams();
        $this->assertEquals($_GET['zoneid'], $zoneid);
        $this->assertEquals($_GET['campaignid'], $campaignid);
        $this->assertEquals($_GET['bannerid'], $bannerid);
        $this->assertEquals($_GET['loc'], $loc);
        $this->assertEquals($_GET['referer'], $referer);
        $this->assertEquals($_GET['dest'], $dest);

        $_COOKIE = [];
        $_GET = [];
        $_POST = [];
        $_REQUEST = [];
        $del = $GLOBALS['_MAX']['CONF']['delivery']['ctDelimiter'];
        $_SERVER['QUERY_STRING'] = 'oaparams=' . strlen($del) . "{$del}zoneid={$zoneid}{$del}campaignid={$campaignid}{$del}bannerid={$bannerid}{$del}loc=" . urlencode($loc) . "{$del}referer=" . urlencode($referer) . "{$del}oadest={$dest}";
        MAX_querystringConvertParams();
        $this->assertEquals($_GET['zoneid'], $zoneid);
        $this->assertEquals($_GET['campaignid'], $campaignid);
        $this->assertEquals($_GET['bannerid'], $bannerid);
        $this->assertEquals($_GET['loc'], $loc);
        $this->assertEquals($_GET['referer'], $referer);
        $this->assertEquals($_GET['dest'], $dest);

        $_COOKIE = $tmpCookie;
        $_GET = $tmpGet;
        $_POST = $tmpPost;
        $_REQUEST = $tmpRequest;

        $_COOKIE = [];
        $_GET = [];
        $_POST = [];
        $_REQUEST = [];
        $del = $GLOBALS['_MAX']['CONF']['delivery']['ctDelimiter'];
        $_SERVER['QUERY_STRING'] = 'oaparams=' . strlen($del) . "{$del}zoneid={$zoneid}{$del}campaignid={$campaignid}{$del}bannerid={$bannerid}{$del}loc=" . urlencode($loc) . "{$del}referer=" . urlencode($referer) . "{$del}dest={$dest}";
        MAX_querystringConvertParams();
        $this->assertEquals($_GET['zoneid'], $zoneid);
        $this->assertEquals($_GET['campaignid'], $campaignid);
        $this->assertEquals($_GET['bannerid'], $bannerid);
        $this->assertEquals($_GET['loc'], $loc);
        $this->assertEquals($_GET['referer'], $referer);
        $this->assertEquals($_GET['dest'], $dest);

        $_COOKIE = $tmpCookie;
        $_GET = $tmpGet;
        $_POST = $tmpPost;
        $_REQUEST = $tmpRequest;
    }
}
