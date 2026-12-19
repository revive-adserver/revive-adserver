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
use DOMDocument;
use DOMXPath;

require_once MAX_PATH . '/lib/max/Delivery/common.php';
require_once MAX_PATH . '/lib/max/Delivery/adRender.php';
// The addUrlParams hook must be a global function, which a namespaced file can't declare
require_once MAX_PATH . '/lib/max/Delivery/tests/data/addUrlParamsHook.php';
/**
 * A class for testing the ad.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 *
 */
#[Group('del')]
class AdRenderTest extends TestCase
{
    private array $aConf;

    protected function setUp(): void
    {
        // Many tests change the configuration
        $this->aConf = $GLOBALS['_MAX']['CONF'];
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['CONF'] = $this->aConf;
    }

    public function testRefererMacroCannotInjectMarkupThroughRequestValues(): void
    {
        $logging = $GLOBALS['_MAX']['CONF']['logging']['adImpressions'];
        $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = true;
        try {
            foreach (['source', 'target'] as $field) {
                foreach (["'><img src=x onerror=alert(1)>", "'><script src=https://example.invalid/x.js></script>"] as $payload) {
                    require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';
                    $code = MAX_adRender($aBanner, 1, $field === 'source' ? '{referer}' : '', $field === 'target' ? '{referer}' : '', referer: $payload);
                    $document = new DOMDocument();
                    $document->loadHTML($code, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                    $xpath = new DOMXPath($document);
                    $this->assertEquals(0, $xpath->query('//script | //*[@onerror]')->length, $field . ': no executable markup');
                    $this->assertEquals(2, $xpath->query('//img')->length, $field . ': only banner and beacon images');
                    $this->assertEquals($aBanner['aMagicMacros']['{referer}'], $payload, 'Legacy referer macro remains unchanged');
                    if ($field === 'source') {
                        $beacon = $xpath->query('//img')->item(1);
                        parse_str(explode('?', $beacon->getAttribute('src'), 2)[1], $query);
                        $this->assertEquals('{referer}', $query[$GLOBALS['_MAX']['CONF']['var']['channel']], 'Beacon source remains literal');
                        parse_str(explode('?', $aBanner['clickUrl'], 2)[1], $clickQuery);
                        $this->assertEquals('{referer}', $clickQuery['source'], 'Click source remains literal');
                    } else {
                        $this->assertEquals('{referer}', $xpath->query('//a')->item(0)->getAttribute('target'), 'Target remains literal');
                    }
                }
            }
            require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';
            MAX_adRender($aBanner, referer: 'https://example.invalid/?a=1&b=2');
            $this->assertEquals('https://example.invalid/?a=1&b=2', $aBanner['aMagicMacros']['{referer}']);
        } finally {
            $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = $logging;
        }
    }

    public function testTextBannerTargetIsEscaped(): void
    {
        $aBanner = [
            'ad_id' => 5,
            'placement_id' => 1,
            'client_id' => 1,
            'type' => 'txt',
            'contenttype' => 'txt',
            'width' => 0,
            'height' => 0,
            'target' => "' onclick=x=1//",
            'url' => 'http://www.example.com',
            'bannertext' => 'Text ad',
            'status' => '',
            'append' => '',
            'prepend' => '',
        ];
        $code = MAX_adRender($aBanner, 1);
        $document = new DOMDocument();
        $document->loadHTML($code, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $this->assertEquals(0, $xpath->query('//*[@onclick]')->length);
        $this->assertEquals("' onclick=x=1//", $xpath->query('//a')->item(0)->getAttribute('target'));
    }

    public function testMacroReplacementDoesNotExpandReplacementValues(): void
    {
        $banner = ['aMagicMacros' => ['{source}' => '{referer}', '{referer}' => 'legacy referer']];
        $this->assertEquals('{referer} legacy referer', _adRenderReplaceMagicMacros($banner, '{source} {referer}'));
        $banner['aMagicMacros'] = ['{source}' => '{foo}', '{foo}' => '{referer}', '{referer}' => 'legacy referer'];
        $this->assertEquals('{foo} {referer} legacy referer', _adRenderReplaceMagicMacros($banner, '{source} {foo} {referer}'));
        $banner['aMagicMacros'] = ['{clickurl}' => 'default click', '{clickurl}https://example.invalid/' => 'custom click'];
        $this->assertEquals('custom click', _adRenderReplaceMagicMacros($banner, '{clickurl}https://example.invalid/'));
    }

    public function testSourceTokensRemainLiteralInTrackingUrls(): void
    {
        $logging = $GLOBALS['_MAX']['CONF']['logging']['adImpressions'];
        $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = true;
        try {
            foreach (['{referer}', '{random}', '{source}', '{target}', '{not_a_macro}'] as $literalSource) {
                require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';
                $code = MAX_adRender($aBanner, 1, $literalSource, referer: 'https://example.invalid/');
                $document = new DOMDocument();
                $document->loadHTML($code, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $beacon = $document->getElementsByTagName('img')->item(1);
                parse_str(explode('?', $beacon->getAttribute('src'), 2)[1], $query);
                $this->assertEquals($query[$GLOBALS['_MAX']['CONF']['var']['channel']], $literalSource);
                parse_str(explode('?', $aBanner['clickUrl'], 2)[1], $clickQuery);
                $this->assertEquals($clickQuery['source'], $literalSource);
            }
        } finally {
            $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = $logging;
        }
    }

    public function testClickMacrosRetainDestinationsAndSignatures(): void
    {
        $hadFoo = array_key_exists('foo', $_REQUEST);
        $previousFoo = $_REQUEST['foo'] ?? null;
        $_REQUEST['foo'] = 'a b&c';
        try {
            foreach (['', '_enc', '_html'] as $suffix) {
                foreach (['', 'https://tracker.invalid/?redirect='] as $tracker) {
                    foreach (['https://destination.invalid/?id={bannerid}&tag={foo_enc}', '//destination.invalid/?id={bannerid}&tag={foo_enc}'] as $destination) {
                        require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';
                        $aBanner['prepend'] = '<a id="custom" href="{clickurl' . $suffix . '}' . $destination . '">Custom</a>';
                        $aBanner['url'] = 'https://default.invalid/?id={bannerid}&tag={foo_enc}';
                        MAX_adRender($aBanner, 1, 'literal source', ct0: $tracker);
                        $macro = '{clickurl' . $suffix . '}' . $destination;
                        $url = $aBanner['aMagicMacros'][$macro];
                        if ($suffix === '_enc') {
                            $url = urldecode($url);
                        } elseif ($suffix === '_html') {
                            $url = htmlspecialchars_decode($url, ENT_QUOTES);
                        }
                        foreach ([$url => 'https://destination.invalid/?id=7&tag=a+b%26c', $aBanner['clickUrl'] => 'https://default.invalid/?id=7&tag=a+b%26c'] as $clickUrl => $expectedDestination) {
                            if ($tracker !== '') {
                                $this->assertTrue(str_starts_with($clickUrl, $tracker));
                                $clickUrl = urldecode(substr($clickUrl, strlen($tracker)));
                            }
                            parse_str(explode('?', $clickUrl, 2)[1], $query);
                            $conf = $GLOBALS['_MAX']['CONF'];
                            $this->assertEquals($expectedDestination, $query[$conf['var']['dest']]);
                            $this->assertEquals($query[$conf['var']['signature']], OX_Delivery_Common_getSignature([7, 1], $expectedDestination));
                        }
                    }
                }
            }
        } finally {
            if ($hadFoo) {
                $_REQUEST['foo'] = $previousFoo;
            } else {
                unset($_REQUEST['foo']);
            }
        }
    }

    public function testHtmlBannerClickAndLogMacros(): void
    {
        foreach (['', '_enc', '_html'] as $suffix) {
            require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';
            $aBanner['type'] = 'html';
            $aBanner['contenttype'] = '';
            $aBanner['htmltemplate'] = $aBanner['htmlcache'] = '<a id="click" href="{clickurl' . $suffix . '}">Click</a><img id="log" src="{logurl' . $suffix . '}">';
            $aBanner['url'] = 'https://destination.invalid/?banner={bannerid}';
            $code = MAX_adRender($aBanner, 1, '{referer}', referer: 'https://publisher.invalid/');
            $document = new DOMDocument();
            $document->loadHTML($code, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);
            $clickUrl = $xpath->query('//a[@id="click"]')->item(0)->getAttribute('href');
            $logUrl = $xpath->query('//img[@id="log"]')->item(0)->getAttribute('src');
            if ($suffix === '_enc') {
                $clickUrl = urldecode($clickUrl);
                $logUrl = urldecode($logUrl);
            }
            $this->assertFalse(str_contains($clickUrl, '{clickurl'));
            $this->assertFalse(str_contains($logUrl, '{logurl'));
            $this->assertFalse(str_contains($logUrl, '{random}'), 'Log URL cache buster is resolved before substitution');
            parse_str(explode('?', $clickUrl, 2)[1], $clickQuery);
            parse_str(explode('?', $logUrl, 2)[1], $logQuery);
            $conf = $GLOBALS['_MAX']['CONF'];
            $destination = 'https://destination.invalid/?banner=7';
            $this->assertEquals($clickQuery[$conf['var']['dest']], $destination);
            $this->assertEquals($clickQuery[$conf['var']['signature']], OX_Delivery_Common_getSignature([7, 1], $destination));
            $this->assertEquals($logQuery[$conf['var']['signature']], OX_Delivery_Common_getSignature(['lg', 7, 1], $logQuery[$conf['var']['timestamp']] ?? ''));
            $this->assertEquals('{referer}', $logQuery[$conf['var']['channel']], 'Source remains literal inside HTML-banner log URLs');
        }
    }

    /**
     * TODO: need data
     *
     */
    public function test_MAX_adRender(): void
    {
        //		$this->sendMessage('test_MAX_adRender');

        //		require_once MAX_PATH . '/lib/max/Delivery/common.php';
        // note: following code to extract test data from db
        //      require_once MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';
        //	    $return = _adRenderImage($aBanner, $zoneId, $source, $target, $ct0, $withText, $logClick, $logView, $richMedia, $loc, $referer, $context);
        //		$this->assertEqual($return, $result);

        // Silly test, test patch OX-2091
        require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';

        $this->assertFalse(isset($aBanner['bannerContent']));
        $this->assertFalse(isset($aBanner['logUrl']));
        $this->assertFalse(isset($aBanner['clickUrl']));

        $return = MAX_adRender($aBanner);

        $this->assertTrue((bool) $aBanner['bannerContent']);
        $this->assertTrue((bool) $aBanner['logUrl']);
        $this->assertTrue((bool) $aBanner['clickUrl']);
    }

    public function test_MAX_adRender_destMagicMacros(): void
    {
        require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';

        $aBanner['url'] .= '/?foo={foo}';
        $_REQUEST['foo'] = 'bar';
        $return = MAX_adRender($aBanner);

        $this->assertMatchesRegularExpression('#foo%3Dbar#', $aBanner['clickUrl']);
    }

    public function test_MAX_adRender_siteVariableEncoding(): void
    {
        require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';

        $hadFoo = array_key_exists('foo', $_REQUEST);
        $previousFoo = $_REQUEST['foo'] ?? null;
        $aBanner['url'] .= '/?foo={foo}&encoded={foo_enc}';
        $_REQUEST['foo'] = 'a b&c';
        MAX_adRender($aBanner);

        $this->assertEquals('a b&amp;c', $aBanner['aMagicMacros']['{foo}']);
        $this->assertEquals('a+b%26c', $aBanner['aMagicMacros']['{foo_enc}']);
        if ($hadFoo) {
            $_REQUEST['foo'] = $previousFoo;
        } else {
            unset($_REQUEST['foo']);
        }
    }

    /**
     * render an ad of type image
     *
     */
    public function test_adRenderImage(): void
    {

        require_once MAX_PATH . '/lib/max/Delivery/common.php';

        // note: following code to extract test data from db
        // require_once MAX_PATH . '/lib/OA/Dal/Delivery/'.$GLOBALS['_MAX']['CONF']['database']['type'].'.php';
        // OA_Dal_Delivery_connect();
        // $aBanner = (array)OA_Dal_Delivery_getAd(7);
        // $prn    = print_r($aBanner, TRUE);

        require MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImage.php';

        $return = _adRenderImage($aBanner, $zoneId, $source, $ct0, $withText, $logClick, $logView, $useAlt, $richMedia, $loc, $referer, $useAppend);
        $this->assertEquals($expect, $return);
    }

    /**
     * @todo further test cases:
     *     presence of individual elements;
     *     processed HTML e.g. macro replacements {clickurl};
     *     logging beacon
     *
     * render an ad of type HTML
     *
     */
    public function test_adRenderHtml(): void
    {

        $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = '';

        require_once MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderHtml.php';
        $ret = _adRenderHtml($aBanner, $zoneId, $source, $ct0, $withText, $logClick, $logView, $useAlt, $loc, $referer);
        $this->assertEquals($expect, $ret);
    }

    /**
     * @todo test for append & prepend
     *
     * render an ad of type Text
     *
     */
    public function test_adRenderText(): void
    {
        // Test that it should generate ad without beacon
        $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = '';
        require_once MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderText.php';
        $return = _adRenderText($aBanner, $zoneId, $source, $ct0, $withText, $logClick, $logView, $useAlt, $richMedia, $loc, $referer);
        $this->assertEquals($expectNoBeacon, $return);

        // Test that it should generate ad beacon
        $GLOBALS['_MAX']['CONF']['logging']['adImpressions'] = true;
        require_once MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderText.php';
        $return = _adRenderText($aBanner, $zoneId, $source, $ct0, $withText, $logClick, $logView, $useAlt, $richMedia, $loc, $referer);
        $this->assertEquals($expect, $return);
    }

    /**
     * Test1: external image with no params and not using alt image
     * Test2: local image with no params and not using alt image
     * Test3: local image with no params and using alt image
     * Test4: local image with params and not using alt image
     *
     * build a file URL
     *
     */
    public function test_adRenderBuildFileUrl(): void
    {
        // Test1
        $aBanner = ['filename' => 'myfile.jpg',
            'alt_filename' => 'myaltfile.jpg',
            'imageurl' => 'http://www.somewhere.com/myimageurl.jpg',
            'type' => 'url',
            'contenttype' => '',
        ];
        $useAlt = false;
        $params = '';
        $ret = _adRenderBuildFileUrl($aBanner, $useAlt, $params);
        $this->assertEquals('http://www.somewhere.com/myimageurl.jpg', $ret);
        // Test2
        $aBanner['type'] = 'web';
        $useAlt = false;
        $params = '';
        $GLOBALS['_MAX']['CONF']['webpath']['images'] = 'www.max.net/www/images';
        $ret = _adRenderBuildFileUrl($aBanner, $useAlt, $params);
        $this->assertEquals('http://www.max.net/www/images/myfile.jpg', $ret);
        // Test3
        $useAlt = true;
        $params = '';
        $ret = _adRenderBuildFileUrl($aBanner, $useAlt, $params);
        $this->assertEquals('http://www.max.net/www/images/myaltfile.jpg', $ret);
        // Test4
        $useAlt = false;
        $params = 'a=1&b=2';
        $ret = _adRenderBuildFileUrl($aBanner, $useAlt, $params);
        $this->assertEquals('http://www.max.net/www/images/myfile.jpg?a=1&b=2', $ret);
    }

    /**
     * build an image URL prefix
     *
     */
    public function test_adRenderBuildImageUrlPrefix(): void
    {

        $GLOBALS['_MAX']['CONF']['webpath']['images'] = 'www.max.net/www/images';
        $ret = _adRenderBuildImageUrlPrefix();
        $this->assertEquals('http://www.max.net/www/images', $ret);
    }

    /**
     * build a log URL
     *
     */
    public function test_adRenderBuildLogURL(): void
    {

        require_once MAX_PATH . '/lib/max/Delivery/common.php';

        $aBanner = [
            'ad_id' => '9999',
            'placement_id' => '111',
            'url' => 'http://www.somewhere.com',
            'contenttype' => '',
        ];
        $zoneId = 1;
        $source = 'test';
        $loc = 'http://www.example.com/page.php?name=value';
        $referer = 'http://www.example.com/referer.php?name=value';
        $amp = '&amp;';
        $return = _adRenderBuildLogURL($aBanner, $zoneId, $source, $loc, $referer, $amp);
        $expect = "http://" . $GLOBALS['_MAX']['CONF']['webpath']['delivery'] . "/lg.php?bannerid=9999&amp;campaignid=111&amp;zoneid=1&amp;source=test&amp;loc=http%3A%2F%2Fwww.example.com%2Fpage.php%3Fname%3Dvalue&amp;referer=http%3A%2F%2Fwww.example.com%2Freferer.php%3Fname%3Dvalue&amp;cb={random}";
        $this->assertTrue(str_starts_with($return, $expect . '&amp;'));
        parse_str(str_replace('&amp;', '&', explode('?', $return, 2)[1]), $params);
        $previousGet = $_GET;
        $_GET = $params;
        $conf = $GLOBALS['_MAX']['CONF'];
        $this->assertTrue((bool) OX_Delivery_Common_checkLogSignature($params[$conf['var']['adId']], $params[$conf['var']['zoneId']]));
        $_GET = $previousGet;
    }

    public function test_adRenderBuildLogURLWithSignature(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $previousSecret = $conf['delivery']['secret'] ?? null;
        $previousValidity = $conf['delivery']['logUrlValidity'] ?? null;
        $previousNow = $GLOBALS['_MAX']['NOW'] ?? null;
        $previousGet = $_GET;
        $check = static function (array $params) use (&$conf): bool {
            $_GET = $params;
            return OX_Delivery_Common_checkLogSignature($params[$conf['var']['adId']], $params[$conf['var']['zoneId']]);
        };
        $conf['delivery']['secret'] = base64_encode('test-delivery-secret');
        $conf['delivery']['logUrlValidity'] = 0;
        $GLOBALS['_MAX']['NOW'] = 1600000000;

        foreach (['&', '&amp;'] as $amp) {
            $url = _adRenderBuildLogURL([
                'ad_id' => 123,
                'placement_id' => 456,
            ], 789, '', '', '', $amp);
            parse_str(str_replace('&amp;', '&', explode('?', $url, 2)[1]), $params);

            $this->assertFalse(isset($params[$conf['var']['timestamp']]));
            $this->assertTrue($check($params));
            $changed = $params;
            $changed[$conf['var']['creativeId']] = '1';
            $this->assertTrue($check($changed));
            $GLOBALS['_MAX']['NOW'] += 3600;
            $this->assertTrue($check($params));
            $GLOBALS['_MAX']['NOW'] = 1600000000;
        }

        $conf['delivery']['logUrlValidity'] = 60;
        $url = _adRenderBuildLogURL(['ad_id' => 123, 'placement_id' => 456], 789, '', '', '', '&');
        parse_str(explode('?', $url, 2)[1], $params);
        $this->assertEquals('1600000000', $params[$conf['var']['timestamp']]);
        $this->assertTrue($check($params));
        $this->assertFalse(hash_equals(
            $params[$conf['var']['signature']],
            OX_Delivery_Common_getSignature([123, 789], $params[$conf['var']['timestamp']]),
        ));
        $GLOBALS['_MAX']['NOW'] += 61;
        $this->assertFalse($check($params));

        $_GET = $previousGet;
        $conf['delivery']['secret'] = $previousSecret;
        if ($previousValidity === null) {
            unset($conf['delivery']['logUrlValidity']);
        } else {
            $conf['delivery']['logUrlValidity'] = $previousValidity;
        }
        if ($previousNow === null) {
            unset($GLOBALS['_MAX']['NOW']);
        } else {
            $GLOBALS['_MAX']['NOW'] = $previousNow;
        }
    }

    public function test_adRenderBuildChainedTrackingFlags(): void
    {
        $hadChain = array_key_exists('adChain', $GLOBALS['_MAX']);
        $previousChain = $GLOBALS['_MAX']['adChain'] ?? null;
        $previousDelimiter = $GLOBALS['_MAX']['MAX_DELIVERY_MULTIPLE_DELIMITER'] ?? null;
        $GLOBALS['_MAX']['MAX_DELIVERY_MULTIPLE_DELIMITER'] = '|';
        $GLOBALS['_MAX']['adChain'] = [
            [
                'ad_id' => 200, 'bannerid' => 200, 'placement_id' => 20, 'zoneid' => 2,
                'block_ad' => '', 'cap_ad' => '', 'session_cap_ad' => '',
                'block_campaign' => '', 'cap_campaign' => '', 'session_cap_campaign' => '',
                'block_zone' => '', 'cap_zone' => '', 'session_cap_zone' => '',
                'viewwindow' => false, 'tracker_status' => true, 'clickwindow' => false,
            ],
            [
                'ad_id' => 300, 'bannerid' => 300, 'placement_id' => 30, 'zoneid' => 3,
                'block_ad' => '', 'cap_ad' => '', 'session_cap_ad' => '',
                'block_campaign' => '', 'cap_campaign' => '', 'session_cap_campaign' => '',
                'block_zone' => '', 'cap_zone' => '', 'session_cap_zone' => '',
                'viewwindow' => true, 'tracker_status' => true, 'clickwindow' => true,
            ],
        ];

        $banner = [
            'ad_id' => 100, 'bannerid' => 100, 'placement_id' => 10, 'url' => 'https://example.test/',
            'block_ad' => '', 'cap_ad' => '', 'session_cap_ad' => '',
            'block_campaign' => '', 'cap_campaign' => '', 'session_cap_campaign' => '',
            'block_zone' => '', 'cap_zone' => '', 'session_cap_zone' => '',
            'viewwindow' => true, 'tracker_status' => true, 'clickwindow' => true,
        ];

        $logUrl = _adRenderBuildLogURL($banner, 1, '', '', '', '&');
        $this->assertMatchesRegularExpression('/' . preg_quote($GLOBALS['_MAX']['CONF']['var']['lastView'] . '=1|0|1', '/') . '/', $logUrl);

        $clickBanner = $banner;
        unset($clickBanner['url']);
        $clickQuery = _adRenderBuildClickQueryString($clickBanner, 1);
        parse_str($clickQuery, $clickParams);
        $this->assertEquals('1|0|1', $clickParams[$GLOBALS['_MAX']['CONF']['var']['lastClick']]);

        $params = _adRenderBuildParams($banner, 1);
        $this->assertMatchesRegularExpression('/__' . preg_quote($GLOBALS['_MAX']['CONF']['var']['lastClick'], '/') . '=1\|0\|1/', $params);

        if ($hadChain) {
            $GLOBALS['_MAX']['adChain'] = $previousChain;
        } else {
            unset($GLOBALS['_MAX']['adChain']);
        }
        if ($previousDelimiter === null) {
            unset($GLOBALS['_MAX']['MAX_DELIVERY_MULTIPLE_DELIMITER']);
        } else {
            $GLOBALS['_MAX']['MAX_DELIVERY_MULTIPLE_DELIMITER'] = $previousDelimiter;
        }
    }

    /**
     * @todo more test cases
     *     referer
     *     loc
     *     zoneid
     *     capping info
     *
     * render an image beacon
     *
     */
    public function test_adRenderImageBeacon(): void
    {

        require_once MAX_PATH . '/lib/max/Delivery/common.php';
        require_once MAX_PATH . '/lib/max/Delivery/tests/data/test_adRenderImageBeacon.php';

        $return = _adRenderImageBeacon($aBanner, $zoneId, $source, $loc, $referer);

        // break known structure into array of individual elements
        $i = preg_match_all('/' . $aPattern['struct'] . '/U', $return, $aMatch);
        $this->assertTrue((bool) $i, 'structure');
    }

    /**
     * build params
     *
     */
    public function test_adRenderBuildParams(): void
    {
        $aBanner = ['bannerid' => '9999',
            'url' => 'http://www.somewhere.com',
            'contenttype' => '',
        ];
        $zoneId = 0;
        $source = '';
        $ct0 = '';
        $logClick = true;
        $conf = $GLOBALS['_MAX']['CONF'];

        $ret = _adRenderBuildParams($aBanner, $zoneId, $source, $ct0, $logClick);
        $this->assertEquals("2__{$conf['var']['adId']}=9999__{$conf['var']['zoneId']}=0__{$conf['var']['cacheBuster']}={random}", $ret);


        $aBanner = ['bannerid' => '9999',
            'url' => 'http://www.example.com/?foo+bar',
            'contenttype' => '',
        ];
        $zoneId = 0;
        $source = '';
        $ct0 = '';
        $logClick = true;
        $conf = $GLOBALS['_MAX']['CONF'];

        $ret = _adRenderBuildParams($aBanner, $zoneId, $source, $ct0, $logClick);
        $this->assertEquals("2__{$conf['var']['adId']}=9999__{$conf['var']['zoneId']}=0__{$conf['var']['cacheBuster']}={random}", $ret);

        // Ignore ct0
        $aBanner = ['bannerid' => '9999',
            'url' => 'http://www.example.com/?foo+bar',
            'contenttype' => '',
        ];
        $zoneId = 0;
        $source = '';
        $ct0 = 'http://www.openx.org/ck.php?foo=bar&dest=';
        $logClick = true;
        $conf = $GLOBALS['_MAX']['CONF'];

        $ret = _adRenderBuildParams($aBanner, $zoneId, $source, $ct0, $logClick);
        $this->assertEquals("2__{$conf['var']['adId']}=9999__{$conf['var']['zoneId']}=0__{$conf['var']['cacheBuster']}={random}", $ret);
    }

    /**
     * build click URL
     *
     */
    public function test_adRenderBuildClickUrl(): void
    {

        // following line suggests that this func not used
        require_once MAX_PATH . '/lib/max/Delivery/common.php';

        $aBanner = [
            'bannerid' => '9999',
            'contenttype' => '',
        ];
        $zoneId = 0;
        $source = '';
        $ct0 = '';
        $logClick = true;
        $conf = $GLOBALS['_MAX']['CONF'];
        $overrideDest = false;

        $ret = _adRenderBuildClickUrl($aBanner, $zoneId, $source, $ct0, $logClick, $overrideDest);
        $this->assertEquals("", $ret);

        $aBanner = [
            'bannerid' => '9999',
            'contenttype' => '',
        ];
        $zoneId = 0;
        $source = '';
        $ct0 = '';
        $logClick = true;
        $conf = $GLOBALS['_MAX']['CONF'];
        $overrideDest = true;

        $ret = _adRenderBuildClickUrl($aBanner, $zoneId, $source, $ct0, $logClick, $overrideDest);
        $this->assertEquals("http://{$GLOBALS['_MAX']['CONF']['webpath']['delivery']}/ck.php?{$conf['var']['params']}=2__{$conf['var']['adId']}=9999__{$conf['var']['zoneId']}=0__{$conf['var']['cacheBuster']}={random}", $ret);

        $aBanner = [
            'bannerid' => '9999',
            'url' => 'http://www.somewhere.com',
            'contenttype' => '',
        ];
        $zoneId = 0;
        $source = '';
        $ct0 = '';
        $logClick = true;
        $conf = $GLOBALS['_MAX']['CONF'];
        $overrideDest = false;

        $ret = _adRenderBuildClickUrl($aBanner, $zoneId, $source, $ct0, $logClick, $overrideDest);
        $this->assertEquals("http://{$GLOBALS['_MAX']['CONF']['webpath']['delivery']}/ck.php?{$conf['var']['params']}=2__{$conf['var']['adId']}=9999__{$conf['var']['zoneId']}=0__{$conf['var']['cacheBuster']}={random}", $ret);
    }

    public function test_adRenderBuildClickQueryString(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];


        // Also test that plugin hook addUrlParams is called
        $GLOBALS['_MAX']['CONF']['deliveryHooks']['addUrlParams'] = 'test:fake';

        $GLOBALS['_MAX']['CONF']['delivery']['secret'] = base64_encode('foobar');

        $aBanner = [
            'bannerid' => '123',
            'url' => 'http://www.example.com/{foo}/',
            'aMagicMacros' => [
                '{foo}' => 'bar',
            ],
        ];
        $zoneId = 456;
        $source = 'whatever';
        $logClick = true;
        $customDest = null;

        $sig = '04ab096c87353cde0ff112949728034bc8d4123ce6a36893135468db9b330a83';
        $dest = urlencode('http://www.example.com/bar/');

        $ret = _adRenderBuildClickQueryString($aBanner, $zoneId, $source, $logClick, $customDest);
        $this->assertEquals("{$conf['var']['adId']}=123&{$conf['var']['zoneId']}=456&source=whatever&add=url&{$conf['var']['signature']}={$sig}&{$conf['var']['dest']}={$dest}", $ret);

        $aBanner = [
            'bannerid' => '123',
            'aMagicMacros' => [
                '{foo}' => 'bar',
            ],
        ];
        $zoneId = 456;
        $source = 'whatever';
        $logClick = true;
        $customDest = 'http://www.example.com/{foo}/';

        $sig = '04ab096c87353cde0ff112949728034bc8d4123ce6a36893135468db9b330a83';
        $dest = urlencode('http://www.example.com/bar/');

        $ret = _adRenderBuildClickQueryString($aBanner, $zoneId, $source, $logClick, $customDest);
        $this->assertEquals("{$conf['var']['adId']}=123&{$conf['var']['zoneId']}=456&source=whatever&add=url&{$conf['var']['signature']}={$sig}&{$conf['var']['dest']}={$dest}", $ret);

        unset($GLOBALS['_MAX']['CONF']['deliveryHooks']['addUrlParams']);
    }

    public function test_adRenderBuildClickQueryStringWithTimestamp(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];


        $GLOBALS['_MAX']['CONF']['delivery']['secret'] = base64_encode('foobar');

        $GLOBALS['_MAX']['NOW'] = gmmktime(10, 0, 0, 2021, 1, 1);

        $aBanner = [
            'bannerid' => '123',
        ];
        $zoneId = 456;
        $source = 'whatever';
        $logClick = true;
        $customDest = null;

        $ret = _adRenderBuildClickQueryString($aBanner, $zoneId, $source, $logClick, $customDest);
        $this->assertEquals("{$conf['var']['adId']}=123&{$conf['var']['zoneId']}=456&source=whatever", $ret);

        $GLOBALS['_MAX']['CONF']['delivery']['clickUrlValidity'] = 100;

        $sig = '708082fb90b7f3ce7f96b13c7f4f1e69f05e6c3d8de86b6b5077071113fc63e4';

        $ret = _adRenderBuildClickQueryString($aBanner, $zoneId, $source, $logClick, $customDest);
        $this->assertEquals("{$conf['var']['adId']}=123&{$conf['var']['zoneId']}=456&source=whatever&{$conf['var']['timestamp']}={$GLOBALS['_MAX']['NOW'] }&{$conf['var']['signature']}={$sig}&{$conf['var']['dest']}=", $ret);
    }


    public function test_adRenderBuildSignedClickUrl(): void
    {
        $conf = $GLOBALS['_MAX']['CONF'];


        $GLOBALS['_MAX']['CONF']['delivery']['secret'] = base64_encode('foobar');
        $GLOBALS['_MAX']['CONF']['delivery']['clickUrlValidity'] = 0;

        $GLOBALS['_MAX']['NOW'] = gmmktime(10, 0, 0, 2021, 1, 1);

        $aBanner = [
            'bannerid' => '123',
        ];
        $zoneId = 456;
        $source = '';
        $ct0 = null;

        $clickUrl = MAX_commonGetDeliveryUrl($GLOBALS['_MAX']['CONF']['file']['signedClick']) . "?{$conf['var']['adId']}=123&{$conf['var']['zoneId']}=456";

        $ret = _adRenderBuildSignedClickUrl($aBanner, $zoneId, $source);
        $this->assertEquals($clickUrl, $ret);

        $ct0 = 'https://thridparty.click.tracking/click?foo=1&bar=2&dest=';

        $ret = _adRenderBuildSignedClickUrl($aBanner, $zoneId, $source, $ct0);
        $this->assertEquals($ct0 . urlencode($clickUrl), $ret);
    }
}
