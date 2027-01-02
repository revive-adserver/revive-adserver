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

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/Delivery/common.php';
/**
 * A class for testing the common.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class CommonTest extends TestCase
{
    public function testConvertEncoding(): void
    {
        $this->assertSame("\xE9", MAX_commonConvertEncoding("\xC3\xA9", 'ISO-8859-1'));
        $this->assertSame("\xC3\xA9", MAX_commonConvertEncoding("\xE9", 'UTF-8', 'ISO-8859-1'));
        $this->assertSame('0', MAX_commonConvertEncoding('0', 'ISO-8859-1'));
        $this->assertSame('0', MAX_commonConvertEncoding("\x30\x00", 'UTF-8', 'UTF-16LE'));
        $this->assertSame('', MAX_commonConvertEncoding('', 'ISO-8859-1'));
    }

    public function testConvertEncodingReturnsOriginalContentOnFailure(): void
    {
        // Depending on the PHP version, UConverter may also warn about the unknown encoding
        set_error_handler(fn (): bool => true, E_WARNING);
        try {
            $this->assertSame('unchanged', MAX_commonConvertEncoding('unchanged', 'invalid-encoding'));
        } finally {
            restore_error_handler();
        }
    }

    public function testConvertEncodingPreservesNestedArrayKeys(): void
    {
        $content = ['text' => "\xC3\xA9", 5 => ['nested' => "\xC3\xA9", 'empty' => '']];
        $expected = ['text' => "\xE9", 5 => ['nested' => "\xE9", 'empty' => '']];
        $this->assertSame($expected, MAX_commonConvertEncoding($content, 'ISO-8859-1'));
    }

    public function testConvertEncodingSkipsUnnecessaryConversions(): void
    {
        $content = ['text' => "\xC3\xA9"];
        $this->assertSame($content, MAX_commonConvertEncoding($content, 'UTF-8'));
        $this->assertSame($content, MAX_commonConvertEncoding($content, ''));
    }

    public function testConvertEncodingUsesWindowsAliasesInBothDirections(): void
    {
        foreach (['windows-1251' => ["\xC0", "\xD0\x90"], 'windows-1255' => ["\xE0", "\xD7\x90"]] as $encoding => [$encoded, $utf8]) {
            $this->assertSame($utf8, MAX_commonConvertEncoding($encoded, 'UTF-8', $encoding));
            $this->assertSame($encoded, MAX_commonConvertEncoding($utf8, $encoding));
        }
    }

    /** @var int */
    public $original_server_port;

    protected function setUp(): void
    {
        $this->original_server_port = $_SERVER['SERVER_PORT'] ?? null;
        $GLOBALS['_MAX']['CONF']['webpath']['delivery'] = 'www.maxstore.net/www/delivery';
        $GLOBALS['_MAX']['CONF']['webpath']['deliverySSL'] = 'secure.maxstore.net/www/delivery';
        $GLOBALS['_MAX']['CONF']['webpath']['images'] = 'www.maxstore.net/www/images';
        $GLOBALS['_MAX']['CONF']['webpath']['imagesSSL'] = 'secure.maxstore.net/www/images';

        $GLOBALS['_MAX']['CONF']['delivery']['secret'] = base64_encode(hash('sha256', 'revive-adserver'));

        unset($GLOBALS['_HEADERS']);
    }

    protected function tearDown(): void
    {
        if ($this->original_server_port) {
            $_SERVER['SERVER_PORT'] = $this->original_server_port;
        }
    }

    public function test_MAX_commonGetDeliveryUrl_Uses_HTTP_Scheme_For_Nonsecure_URLs(): void
    {
        $_SERVER['SERVER_PORT'] = 80;
        $GLOBALS['_MAX']['CONF']['openads']['sslPort'] = 443;
        $url = MAX_commonGetDeliveryUrl('test.html');
        $this->assertEquals('http://www.maxstore.net/www/delivery/test.html', $url, "HTTP delivery on standard, non-secure ports only need to generate plain HTTP URLs for delivery, with no explicit port.");
    }

    public function test_MAX_commonGetDeliveryUrl_Uses_HTTPS_Scheme_For_Secure_URLs(): void
    {
        $_SERVER['SERVER_PORT'] = 443;
        $GLOBALS['_MAX']['SSL_REQUEST'] = true;
        $GLOBALS['_MAX']['CONF']['openads']['sslPort'] = 443;
        $url = MAX_commonGetDeliveryUrl('test.html');
        $this->assertEquals('https://secure.maxstore.net/www/delivery/test.html', $url, "Delivery requests that come in on the 'secure port' should use HTTPS URLs. %s");
        // variables.php sets it, and later tests read it
        $GLOBALS['_MAX']['SSL_REQUEST'] = false;
    }

    public function test_MAX_commonGetDeliveryUrl_Includes_Nonstandard_Secure_Port_Number(): void
    {
        $_SERVER['SERVER_PORT'] = 4430;
        $GLOBALS['_MAX']['SSL_REQUEST'] = true;
        $GLOBALS['_MAX']['CONF']['openads']['sslPort'] = 4430;
        $url = MAX_commonGetDeliveryUrl('test.html');
        $this->assertEquals('https://secure.maxstore.net:4430/www/delivery/test.html', $url, "A non-standard port number should be explicitly provided in delivery URLs. %s");
        unset($_SERVER['HTTPS']);
        // variables.php sets it, and later tests read it
        $GLOBALS['_MAX']['SSL_REQUEST'] = false;
    }

    /**
     * Test1 return a URL
     * A function to generate the URL for delivery scripts.
     *
     * @param string $file The file name of the delivery script.
     * @return string The URL to the delivery script.
     */
    public function test_MAX_commonConstructDeliveryUrl(): void
    {
        $GLOBALS['_MAX']['CONF']['webpath']['delivery'] = 'www.maxstore.net/www/delivery';
        $file = 'test.html';
        $ret = MAX_commonConstructDeliveryUrl($file);
        $this->assertEquals('http://www.maxstore.net/www/delivery/test.html', $ret);
    }

    /**
     * Test1 return secure URL
     * A function to generate the secure URL for delivery scripts.
     *
     * @param string $file The file name of the delivery script.
     * @return string The URL to the delivery script.
     */
    public function test_MAX_commonConstructSecureDeliveryUrl(): void
    {
        $GLOBALS['_MAX']['CONF']['webpath']['deliverySSL'] = 'secure.maxstore.net/www/delivery';
        $GLOBALS['_MAX']['CONF']['openads']['sslPort'] = 444;
        $file = 'test.html';
        $ret = MAX_commonConstructSecureDeliveryUrl($file);
        $this->assertEquals('https://secure.maxstore.net:444/www/delivery/test.html', $ret);
    }

    /**
     * Test1: return unsecure URL
     * Test2: return secure URL
     * A function to generate the URL for delivery scripts without a protocol.
     *
     * @param string $file The file name of the delivery script.
     * @param boolean $ssl Use the SSL delivery path (true) or not. Default is false.
     * @return string The parital URL to the delivery script (i.e. without
     *                an 'http:' or 'https:' prefix).
     */
    public function test_MAX_commonConstructPartialDeliveryUrl(): void
    {
        $GLOBALS['_MAX']['CONF']['webpath']['deliverySSL'] = 'secure.maxstore.net/www/delivery';
        $GLOBALS['_MAX']['CONF']['webpath']['delivery'] = 'www.maxstore.net/www/delivery';
        $file = 'test.html';
        // Test1
        $ret = MAX_commonConstructPartialDeliveryUrl($file, false);
        $this->assertEquals('//www.maxstore.net/www/delivery/test.html', $ret);
        // Test2
        $ret = MAX_commonConstructPartialDeliveryUrl($file, true);
        $this->assertEquals('//secure.maxstore.net/www/delivery/test.html', $ret);
    }

    /**
     * Remove an assortment of special characters from a variable or array:
     * 1.  Strip slashes if magic quotes are turned on.
     * 2.  Strip out any HTML
     * 3.  Strip out any CRLF
     * 4.  Remove any white space
     *
     * @access  public
     * @param   string $var  The variable to process.
     * @return  string       $var, minus any special quotes.
     */
    public function test_MAX_commonRemoveSpecialChars(): void
    {
        $strIn0 = "Mr O'Reilly<br />" . chr(13) . chr(10);
        $strIn1 = "'Mr Reilly'\r\n";

        $strRe0 = "Mr O'Reilly";
        $strRe1 = "'Mr Reilly'";
        $aIn = [0 => $strIn0,
            1 => [0 => $strIn1],
        ];
        MAX_commonRemoveSpecialChars($aIn);
        $prn = var_export($aIn[1][0], true);

        $this->assertEquals($aIn[0], $strRe0);
        $this->assertEquals($aIn[1][0], $strRe1, 'test_MAX_commonRemoveSpecialChars');
    }

    /**
     * TODO: implement as web test
     * This function sends the anti-caching headers when called
     *
     */
    public function test_MAX_commonSetNoCacheHeaders(): void
    {
        $this->markTestIncomplete('Not implemented');
    }

    /**
     * Test1: return urldecoded/decrypted string
     * Test2: return urldecoded string
     *
     * This function takes the "source" value and normalises it
     * and encrypts it if necessary
     *
     * @param string The value from the source parameter
     * @return string Encrypted source
     */
    public function test_MAX_commonDeriveSource(): void
    {
        $str = "http://www.somewhere.com/index.php?a=this is a file&b=43589uhhjkh";
        // Test1: obfuscate (encrypt) and return
        $source = urlencode($str);
        $GLOBALS['_MAX']['CONF']['delivery']['obfuscate'] = 1;
        $expect = '{obfs:220208208212266277277205205205278209213215223205220223210223278225213215277219214224223204278212220212261227263208220219209292219209292227292222219216223286226263272273271268267207220220218217220}';
        $return = MAX_commonDeriveSource($source);
        $this->assertEquals($expect, $return);
        // Test2: urldecode and return
        $source = urlencode($str);
        $GLOBALS['_MAX']['CONF']['delivery']['obfuscate'] = 0;
        $expect = $str;
        $return = MAX_commonDeriveSource($source);
        $this->assertEquals($expect, $return);
    }

    /**
     * Test the _MAX_commonEncrypt and _MAX_commonDecrypt functions.
     */
    public function test_MAX_commonEncryptDecrypt(): void
    {
        $string = 'Lorem ipsum dolor sit amet ipso facto';
        $GLOBALS['_MAX']['CONF']['delivery']['obfuscate'] = 1;
        $retEnc = MAX_commonEncrypt($string);
        $this->assertNotEquals($string, $retEnc);
        $retDec = MAX_commonDecrypt($retEnc);
        $this->assertNotEquals($retDec, $retEnc);
        $this->assertEquals($string, $retDec);

        $GLOBALS['_MAX']['CONF']['delivery']['obfuscate'] = 0;
        $retDec = MAX_commonDecrypt($string);
        $this->assertEquals($string, $retDec);
    }

    public function test_MAX_commonInitVariables(): void
    {
        // Test 1 : common defaults
        $GLOBALS['_MAX']['CONF']['delivery']['obfuscate'] = 1;

        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;

        MAX_commonInitVariables();

        $this->assertEquals([], $context, '$context');
        $this->assertEquals('{obfs:}', $source, '$source'); // only if conf->obfuscate
        $this->assertEquals('', $target, '$target');
        $this->assertEquals('', $withText, '$withText');
        $this->assertEquals(0, $withtext, '$withtext');
        $this->assertEquals($withtext, $withText, '$withtext/$withText');
        $this->assertEquals('', $ct0, '$ct0');
        $this->assertEquals('', $what, '$what');
        $this->assertTrue(in_array($loc, [stripslashes($loc), $_SERVER['HTTP_REFERER'] ?? '', '']));
        $this->assertEquals(null, $referer, '$referer');
        $this->assertEquals(null, $zoneid, '$zoneid');
        $this->assertEquals(null, $campaignid, '$campaignid');
        $this->assertEquals(null, $bannerid, '$bannerid');

        $GLOBALS['_MAX']['CONF']['delivery']['obfuscate'] = 0;

        // Test 2 : non-numeric id fields should be emptied
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;

        $zoneid = '1 and (select * from users)';
        $campaignid = '1 and (select * from users)';
        $bannerid = '1 and (select * from users)';
        $clientid = '1 and (select * from users)';

        MAX_commonInitVariables();

        $this->assertEquals('', $GLOBALS['zoneid']);
        $this->assertEquals('', $GLOBALS['campaignid']);
        $this->assertEquals('', $GLOBALS['clientid']);
        $this->assertEquals('', $GLOBALS['bannerid']);
        $this->assertEquals('', $GLOBALS['what']);

        // Test 3 : "what" field should get value from id field
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $bannerid = '456';
        MAX_commonInitVariables();
        $this->assertEquals('bannerid:456', $GLOBALS['what']);

        // Test 4 : id fields should get value from "what" field
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $what = 'bannerid:456';
        MAX_commonInitVariables();
        $this->assertEquals('bannerid:456', $GLOBALS['what']);
        $this->assertEquals('456', $GLOBALS['bannerid']);

        // Test 5 : bad what field should leave empty what and id field
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;

        $what = 'bannerid:1 and (select * from users)';
        MAX_commonInitVariables();
        $this->assertEquals('bannerid:1 and (select * from users)', $GLOBALS['what']);
        $this->assertEquals('', $GLOBALS['bannerid']);

        // Test 6 : target and charset fields should contain no whitespace
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $target = '';
        $charset = '';
        MAX_commonInitVariables();
        $this->assertEquals('', $GLOBALS['target']);
        $this->assertEquals('UTF-8', $GLOBALS['charset']);

        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $target = 'select * from users';
        $charset = 'select * from users';
        MAX_commonInitVariables();
        $this->assertEquals('', $GLOBALS['target']);
        $this->assertEquals('UTF-8', $GLOBALS['charset']);

        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $target = '_self';
        $charset = 'LATIN-1';
        MAX_commonInitVariables();
        $this->assertEquals('_self', $GLOBALS['target']);
        $this->assertEquals('LATIN-1', $GLOBALS['charset']);

        foreach (['_blank', '_self', '_parent', '_top', 'Frame_123', 'FRAME', '0', '{referer}', 'frame-name', 'frame.name', "frame\n", "frame\r", "frame\t", '<script>', ['frame']] as $requestedTarget) {
            $this->_unsetMAXGlobals();
            $GLOBALS['target'] = $requestedTarget;
            MAX_commonInitVariables();
            $expected = in_array($requestedTarget, ['_blank', '_self', '_parent', '_top', 'Frame_123', 'FRAME', '0'], true) ? $requestedTarget : '';
            $this->assertSame($expected, $GLOBALS['target'], 'Only ASCII letters, digits and underscores are accepted in target');
        }

        $get = $_GET;
        $validCt0 = [
            'https://tracker.example/?redirect=',
            'http://tracker.example:8080/c?a=1&b=2&u=',
            'https://tracker_1.example/c/',
            'https://ad.doubleclick.net/clk;123;456;a?https%3a%2f%2fexample.com%2f%3f',
            'https://adclick.g.doubleclick.net/pcs/click?xai=AKAOjst_x-Y&sig=Cg0Ar&fbs_aeid=[gw_fbsaeid]&urlfix=1&adurl=',
        ];
        $invalidCt0 = [
            '',
            'foo',
            '//t.example/',
            'javascript://t.example/%0aalert(1)',
            'https://',
            ' https://t.example/',
            "https://t.example/\n",
            "https://t.example/\xe9",
            'https://t.example/a b',
            'https://t.example/"><script>alert(1)</script>',
            "https://t.example/');alert(1)//",
            'https://t.example/`${alert(1)}`',
            'https://t.example/\\";alert(1)//',
            'https://t.example/&#39;);alert(1)//',
            'https://t.example/&#x27);alert(1)//',
            'https://t.example/&apos;);alert(1)//',
            'https://t.example/&quot);alert(1)//',
            'https://t.example/{referer}',
            ['https://t.example/'],
        ];
        foreach ([...$validCt0, ...$invalidCt0] as $requestedCt0) {
            $this->_unsetMAXGlobals();
            $_GET['ct0'] = $requestedCt0;
            MAX_commonInitVariables();
            $expected = in_array($requestedCt0, $validCt0, true) ? $requestedCt0 : '';
            $this->assertSame($expected, $GLOBALS['ct0'], 'Only HTTP(S) URLs which cannot break out of the banner markup are accepted in ct0');
        }
        $_GET = $get;

        // Test 7 : withtext and withText fields (numeric 0 or 1)
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $withText = 1;
        MAX_commonInitVariables();
        $this->assertEquals(1, $GLOBALS['withText']);
        $this->assertEquals(1, $GLOBALS['withtext']);

        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $withtext = 1;
        MAX_commonInitVariables();
        $this->assertFalse(isset($GLOBALS['withText']));
        $this->assertEquals(1, $GLOBALS['withtext']);

        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        $withtext = 'select * from users';
        MAX_commonInitVariables();
        $this->assertEquals(0, $GLOBALS['withtext']);

        // Test 8 : URLs...
        $this->_unsetMAXGlobals();
        global $context, $source, $target, $withText, $withtext, $ct0, $what, $loc, $referer, $zoneid, $campaignid, $bannerid, $clientid, $charset;
        //$ct0    = '';
        //$loc    = '';
        //$referer = '';
    }

    public function _unsetMAXGlobals()
    {
        unset($GLOBALS['zoneid']);
        unset($GLOBALS['campaignid']);
        unset($GLOBALS['clientid']);
        unset($GLOBALS['bannerid']);
        unset($GLOBALS['what']);
        unset($GLOBALS['target']);
        unset($GLOBALS['charset']);
        unset($GLOBALS['withText']);
        unset($GLOBALS['withtext']);

        MAX_commonRegisterGlobalsArray(['context', 'source', 'target', 'withText', 'withtext', 'ct0', 'what', 'loc', 'referer', 'zoneid', 'campaignid', 'bannerid', 'clientid', 'charset']);
    }


    #[DataProvider('adStatusProvider')]
    public function test_MAX_commonIsAdInactive(bool $expected, mixed $adStatus, mixed $campaignStatus): void
    {
        $this->assertSame($expected, MAX_commonIsAdInactive([
            'status' => $adStatus,
            'campaign_status' => $campaignStatus,
        ]));
    }

    public static function adStatusProvider(): array
    {
        return [
            'both running' => [false, OA_ENTITY_STATUS_RUNNING, OA_ENTITY_STATUS_RUNNING],
            'both running, as strings' => [false, '0', '0'],
            'banner paused' => [true, OA_ENTITY_STATUS_PAUSED, OA_ENTITY_STATUS_RUNNING],
            'banner paused, as strings' => [true, '1', '0'],
            'campaign paused' => [true, OA_ENTITY_STATUS_RUNNING, OA_ENTITY_STATUS_PAUSED],
            'campaign awaiting' => [true, OA_ENTITY_STATUS_RUNNING, OA_ENTITY_STATUS_AWAITING],
            'campaign expired' => [true, OA_ENTITY_STATUS_RUNNING, OA_ENTITY_STATUS_EXPIRED],
            'both paused' => [true, OA_ENTITY_STATUS_PAUSED, OA_ENTITY_STATUS_PAUSED],
        ];
    }

    public function test_MAX_commonGetBlockedAccountBanner(): void
    {
        $aConf = $GLOBALS['_MAX']['CONF'];
        $GLOBALS['_MAX']['CONF']['defaultBanner']['inactiveAccountHtmlBanner'] = '<h1>Inactive</h1>';
        $GLOBALS['_MAX']['CONF']['defaultBanner']['suspendedAccountHtmlBanner'] = '<h1>Suspended</h1>';

        // The status is null if the advertiser doesn't belong to any manager account
        foreach ([OA_ENTITY_STATUS_RUNNING, '0', null] as $status) {
            $this->assertNull(MAX_commonGetBlockedAccountBanner($status));
        }

        foreach ([OA_ENTITY_STATUS_INACTIVE, (string) OA_ENTITY_STATUS_INACTIVE] as $status) {
            $this->assertSame('<h1>Inactive</h1>', MAX_commonGetBlockedAccountBanner($status)['default_banner_html']);
        }

        foreach ([OA_ENTITY_STATUS_PAUSED, (string) OA_ENTITY_STATUS_PAUSED] as $status) {
            $this->assertSame('<h1>Suspended</h1>', MAX_commonGetBlockedAccountBanner($status)['default_banner_html']);
        }

        $GLOBALS['_MAX']['CONF'] = $aConf;
    }

    /**
     * @todo create this as web test as it sends headers
     *
     */
    public function test_MAX_commonDisplay1x1(): void
    {
        $this->assertTrue(true);
    }

    public function test_OX_Delivery_Common_checkClickSignature_noTimestamp(): void
    {
        $previousGet = $_GET;
        $_GET = [];
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(0, 0, ''));

        // Valid destination and signature
        $_GET['sig'] = OX_Delivery_Common_getSignature([1, 1], 'http://example.com/');
        $this->assertTrue((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/'));

        // Tamper with IDs or destination
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/foo.html'));
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 2, 'http://example.com/'));
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(2, 1, 'http://example.com/'));

        $_GET['sig'] = ['invalid'];
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/'));
        $_GET = $previousGet;
    }

    public function test_OX_Delivery_Common_getSignature_requiresSecret(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $previousSecret = $conf['delivery']['secret'];
        $conf['delivery']['secret'] = '';

        try {
            OX_Delivery_Common_getSignature([1, 1], 'test');
            $this->fail('Expected an exception for an empty delivery secret');
        } catch (InvalidArgumentException $e) {
            $this->assertEquals('Empty delivery secret', $e->getMessage());
        } finally {
            $conf['delivery']['secret'] = $previousSecret;
        }
    }

    public function test_OX_Delivery_Common_checkClickSignature_withTimestamp(): void
    {
        $previousGet = $_GET;
        $_GET = [];
        // Set Now
        $GLOBALS['_MAX']['NOW'] = gmmktime(10, 50, 0, 2, 25, 2021);

        // Sign with no URL, hence using the current time
        $_GET['ts'] = (string) MAX_commonGetTimeNow();
        $_GET['sig'] = OX_Delivery_Common_getSignature([1, 1], $_GET['ts']);

        // Advance the wall clock
        $GLOBALS['_MAX']['NOW'] += 30;

        // Zero validity
        $GLOBALS['_MAX']['CONF']['delivery']['clickUrlValidity'] = 0;
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/'));

        // Smaller validity
        $GLOBALS['_MAX']['CONF']['delivery']['clickUrlValidity'] = 15;
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/'));

        // Bigger validity
        $GLOBALS['_MAX']['CONF']['delivery']['clickUrlValidity'] = 60;
        $this->assertTrue((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/foo.html'));

        // Exact validity, any dest is ok
        $GLOBALS['_MAX']['CONF']['delivery']['clickUrlValidity'] = 30;
        $this->assertTrue((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/'));
        $this->assertTrue((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'https://example.com/'));
        $this->assertTrue((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'https://example.com/foo.html'));

        // Unless no destitaion, protocol is not http(s) or IDs have been tampered with
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, ''));
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'ftp://example.com/'));
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 2, 'http://example.com/'));
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(2, 1, 'http://example.com/'));

        // Or maybe the timestamp
        $_GET['ts'] = $GLOBALS['_MAX']['NOW'] - 15;
        $this->assertFalse((bool) OX_Delivery_Common_checkClickSignature(1, 1, 'http://example.com/foobar.html'));

        // Cleanup
        $_GET = $previousGet;
        unset($GLOBALS['_MAX']['NOW']);
    }

    public function test_OX_Delivery_Common_checkLogSignature(): void
    {
        $conf = &$GLOBALS['_MAX']['CONF'];
        $previousValidity = $conf['delivery']['logUrlValidity'] ?? null;
        $previousNow = $GLOBALS['_MAX']['NOW'] ?? null;
        $previousGet = $_GET;
        $check = static function (array $params) use (&$conf): bool {
            $_GET = $params;
            return OX_Delivery_Common_checkLogSignature(
                $params[$conf['var']['adId']] ?? null,
                $params[$conf['var']['zoneId']] ?? null,
            );
        };
        $conf['delivery']['logUrlValidity'] = 60;
        $GLOBALS['_MAX']['NOW'] = 1600000000;
        $params = [
            $conf['var']['adId'] => '12|34',
            $conf['var']['zoneId'] => '9|10',
            $conf['var']['creativeId'] => '5|6',
            $conf['var']['timestamp'] => (string) $GLOBALS['_MAX']['NOW'],
        ];
        $params[$conf['var']['signature']] = OX_Delivery_Common_getSignature(['lg', '12|34', '9|10'], $params[$conf['var']['timestamp']]);

        $this->assertTrue($check($params));
        $GLOBALS['_MAX']['NOW'] += 60;
        $this->assertTrue($check($params));
        $GLOBALS['_MAX']['NOW']++;
        $this->assertFalse($check($params));

        $GLOBALS['_MAX']['NOW'] = 1600000000;
        $changed = $params;
        $changed[$conf['var']['adId']] = '12|35';
        $this->assertFalse($check($changed));
        $changed[$conf['var']['adId']] = ['12', '34'];
        $this->assertFalse($check($changed));
        $changed = $params;
        $changed[$conf['var']['zoneId']] = ['9', '10'];
        $this->assertFalse($check($changed));
        $changed = $params;
        $changed[$conf['var']['creativeId']] = '5|7';
        $this->assertTrue($check($changed));
        $changed = $params;
        $changed[$conf['var']['timestamp']] = '1600000001';
        $this->assertFalse($check($changed));
        $changed = $params;
        unset($changed[$conf['var']['signature']]);
        $this->assertFalse($check($changed));
        $changed = $params;
        unset($changed[$conf['var']['timestamp']]);
        $this->assertFalse($check($changed));
        $changed[$conf['var']['signature']] = OX_Delivery_Common_getSignature(['lg', '12|34', '9|10'], '');
        // A URL without a timestamp remains valid if expiry is enabled later.
        $this->assertTrue($check($changed));

        $GLOBALS['_MAX']['NOW']--;
        $this->assertFalse($check($params));
        $conf['delivery']['logUrlValidity'] = 0;
        unset($params[$conf['var']['timestamp']]);
        $params[$conf['var']['signature']] = OX_Delivery_Common_getSignature(['lg', '12|34', '9|10'], '');
        $GLOBALS['_MAX']['NOW'] += 3600;
        $this->assertTrue($check($params));
        $this->assertFalse($check([]));
        $changed = $params;
        $changed[$conf['var']['zoneId']] = '9|11';
        $this->assertFalse($check($changed));
        $_GET = $previousGet;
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

    public function test_OX_Delivery_Common_sendPreconnectHeaders(): void
    {
        $aConf = &$GLOBALS['_MAX']['CONF'];

        $GLOBALS['_MAX']['SSL_REQUEST'] = false;
        OX_Delivery_Common_sendPreconnectHeaders();
        $this->assertTrue(empty($GLOBALS['_HEADERS']));

        $GLOBALS['_MAX']['SSL_REQUEST'] = true;
        $this->assertEquals(
            explode('/', $aConf['webpath']['imagesSSL'])[0],
            explode('/', $aConf['webpath']['deliverySSL'])[0],
        );
        OX_Delivery_Common_sendPreconnectHeaders();
        $this->assertTrue(empty($GLOBALS['_HEADERS']));

        $aConf['delivery']['relPreconnect'] = true;
        $aConf['webpath']['imagesSSL'] = 'cdn.example.com';
        OX_Delivery_Common_sendPreconnectHeaders();
        $this->assertEquals(
            [
                'Link: cdn.example.com; rel=preconnect',
            ],
            $GLOBALS['_HEADERS'],
        );
        $GLOBALS['_HEADERS'] = [];

        $aConf['delivery']['relPreconnect'] = false;
        $aConf['webpath']['imagesSSL'] = 'cdn.example.com';
        OX_Delivery_Common_sendPreconnectHeaders();
        $this->assertEquals(
            [
                'Link: cdn.example.com; rel=dns-prefetch',
            ],
            $GLOBALS['_HEADERS'],
        );
        $GLOBALS['_HEADERS'] = [];
        $GLOBALS['_MAX']['SSL_REQUEST'] = false;
    }

    public function test_MAX_redirect(): void
    {
        // Used by MAX_sendStatusCode()
        $serverProtocol = $_SERVER['SERVER_PROTOCOL'] ?? null;
        $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';

        $aUrls = [
            'https://www.example.com/a?b=c' => 'https://www.example.com/a?b=c',
            'https://bücher.example/a' => 'https://xn--bcher-kva.example/a',
            // The host is converted to lowercase, even when it starts with a digit
            'https://1Foo.example.com/A' => 'https://1foo.example.com/A',
            // No host
            'tel:+123456789' => 'tel:+123456789',
            'mailto:foo@example.com' => 'mailto:foo@example.com',
            '/foo/bar' => '/foo/bar',
            'http:///bad' => 'http:///bad',
            // Hosts that can't be converted
            'https://r3---sn-abc.example.com/a' => 'https://r3---sn-abc.example.com/a',
            'https://-foo.example.com/a' => 'https://-foo.example.com/a',
            'https://[::1]/a' => 'https://[::1]/a',
        ];

        foreach ($aUrls as $url => $expected) {
            $GLOBALS['_HEADERS'] = [];
            MAX_redirect($url);
            $this->assertSame('Location: ' . $expected, $GLOBALS['_HEADERS'][0] ?? null);
        }

        foreach (['javascript:alert(1)', 'data:text/html,foo'] as $url) {
            $GLOBALS['_HEADERS'] = [];
            MAX_redirect($url);
            $this->assertSame([], $GLOBALS['_HEADERS']);
        }

        $_SERVER['SERVER_PROTOCOL'] = $serverProtocol;
    }

    public function testGetPluginScriptName(): void
    {
        $this->assertSame('deliveryLog:oxLogVast:vastEvent', OX_Delivery_Common_getPluginScriptName('videoAds:vastEvent'));
        $this->assertSame('deliveryLog:oxLogVast:vastEvent', OX_Delivery_Common_getPluginScriptName('deliveryLog:oxLogVast:vastEvent'));
        $this->assertSame('videoAds:other', OX_Delivery_Common_getPluginScriptName('videoAds:other'));
    }

    #[DataProvider('pluginScriptProvider')]
    public function testIsPluginScriptEnabled(bool $expected, string $script): void
    {
        $GLOBALS['_MAX']['CONF']['plugins'] = ['onPackage' => 1, 'offPackage' => 0];
        $GLOBALS['_MAX']['CONF']['pluginGroupComponents'] = ['on' => 1, 'off' => 0];

        $this->assertSame($expected, OX_Delivery_Common_isPluginScriptEnabled($script));
    }

    public static function pluginScriptProvider(): array
    {
        return [
            'enabled' => [true, 'bannerTypeHtml:on:script'],
            'disabled' => [false, 'bannerTypeHtml:off:script'],
            'not installed' => [false, 'bannerTypeHtml:unknown:script'],
            'enabled, script of the plugin' => [true, 'on:script'],
            'disabled, script of the plugin' => [false, 'off:script'],
            'enabled, script of the package' => [true, 'onPackage:script'],
            'disabled, script of the package' => [false, 'offPackage:script'],
            'not named after a plugin' => [true, 'unknown:script'],
            'slashes' => [false, 'bannerTypeHtml/off/script'],
            'extra separators' => [false, ':.:/off::script'],
        ];
    }
}
