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

/**
 * @package    MaxDelivery
 * @subpackage TestSuite Data
 */

$zoneId = 0;
$source = '';
$ct0 = '';
$withText = false;
$logClick = true;
$logView = true;
$useAlt = false;
$loc = 0;
$referer = 'http://some.referrer.com/';
$richMedia = false;
$conf = $GLOBALS['_MAX']['CONF'];

$aBanner = [
    'ad_id' => 5,
    'placement_id' => 1,
    'active' => 't',
    'name' => 'Text ad',
    'type' => 'txt',
    'contenttype' => 'txt',
    'pluginversion' => 0,
    'filename' => '',
    'imageurl' => '',
    'htmltemplate' => '',
    'htmlcache' => '',
    'width' => 0,
    'height' => 0,
    'weight' => 1,
    'seq' => 0,
    'target' => '_blank',
    'url' => 'http://www.m3.net',
    'alt' => '',
    'status' => '',
    'bannertext' => 'm3 media services',
    'adserver' => '',
    'block' => 0,
    'capping' => 0,
    'session_capping' => 0,
    'compiledlimitation' => true,
    'append' => '',
    'prepend' => '',
    'bannertype' => 0,
    'alt_filename' => '',
    'alt_imageurl' => '',
    'alt_contenttype' => '',
];

$expectNoBeacon =
"<a href='{clickurl_html}' target='{target}' rel='{rel}'>m3 media services</a>";
$expect = $expectNoBeacon .
"<div id='beacon_{random}' style='position: absolute; left: 0px; top: 0px; visibility: hidden;'><img src='http://{$GLOBALS['_MAX']['CONF']['webpath']['delivery']}/{$GLOBALS['_MAX']['CONF']['file']['log']}?{$conf['var']['adId']}=5&amp;campaignid=1&amp;{$conf['var']['zoneId']}=0&amp;referer=http%3A%2F%2Fsome.referrer.com%2F&amp;cb={random}" .
"&amp;{$conf['var']['signature']}=" . OX_Delivery_Common_getSignature(['lg', 5, 0], '') . "' width='0' height='0' alt='' style='width: 0px; height: 0px;' /></div>";
