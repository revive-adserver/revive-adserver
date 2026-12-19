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

namespace RV\Tests\Unit\Max\Other;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/max/other/common.php';
/*
 * A class for testing the lib-geometry.
 *
 * @package    OpenXPlugin
 * @subpackage TestSuite
 */
#[Group('mol')]
class CommonTest extends TestCase
{
    public function test_MAX_isAnonymous(): void
    {
        $this->assertTrue((bool) MAX_isAnonymous(true));
        $this->assertTrue((bool) MAX_isAnonymous('t'));
        $this->assertFalse((bool) MAX_isAnonymous(false));
        $this->assertFalse((bool) MAX_isAnonymous('f'));
    }

    public function test_MAX_commonSlashArray(): void
    {
        $strIn0 = "Mr O\'Reilly";
        $strIn1 = '"Mr Reilly"\n';
        $strRe0 = addslashes($strIn0);
        $strRe1 = addslashes($strIn1);

        $aIn = [0 => $strIn0,
            1 => [0 => $strIn1],
        ];
        $aRet = MAX_commonSlashArray($aIn);

        $this->assertEquals($strRe0, $aRet[0]);
        $this->assertEquals($strRe1, $aRet[1][0]);
    }


    public function test_MAX_commonUnslashArray(): void
    {
        $sValue = 'abcd';
        $this->assertEquals('abcd', MAX_commonUnslashArray($sValue));
        $sValue = 'ab\\cd';
        $this->assertEquals('abcd', MAX_commonUnslashArray($sValue));
        $sValue = 'ab\\\\cd';
        $this->assertEquals('ab\\cd', MAX_commonUnslashArray($sValue));
        $aValue = ['abcd', 'ab\\cd', 'ab\\\\cd'];
        $this->assertEquals(['abcd', 'abcd', 'ab\\cd'], MAX_commonUnslashArray($aValue));
        $aValue = ['abcd', 'ab\\cd', 'ab\\\\cd', ['abcd', 'ab\\\\cd']];
        $this->assertEquals(['abcd', 'abcd', 'ab\\cd', ['abcd', 'ab\\cd']], MAX_commonUnslashArray($aValue));
    }


    public function test_Max_commonGetValueSlashed(): void
    {
        $this->markTestSkipped('Disabled since the SimpleTest suite');
        // Please see the description below
        //        $_REQUEST['aaa'] = 'blah\'';
        //        $this->assertEqual('blah\\\'', MAX_commonGetValue('aaa'));
        //        $this->assertEqual('ccc', MAX_commonGetValue('ddd', 'ccc'));
        //        $this->assertNull(MAX_commonGetValue('ddd'));
    }


    public function test_Max_commonGetValueUnslashed(): void
    {
        $this->markTestSkipped('Disabled since the SimpleTest suite');
        // Please let me know how to test such functionality in PHP if I can't change
        // the php configuration run-time? We need some facility for running some
        // tests in different configurations.
        //        $_REQUEST['aaa'] = 'blah\\\'';
        //        $this->assertEqual('blah\'', MAX_commonGetValueUnslashed('aaa'));
    }


    public function test_MAX_commonGetPostValueUnslashed(): void
    {
        $post = $_POST;
        $get = $_GET;
        $cookie = $_COOKIE;
        $request = $_REQUEST;
        $_POST = [];
        $_GET = [];
        $_COOKIE = $_REQUEST = ['legacy' => 'cookie'];

        $this->assertNull(MAX_commonGetPostValueUnslashed('legacy'));
        $this->assertEquals('default', MAX_commonGetPostValueUnslashed('legacy', ' default '));
        $_GET['legacy'] = ' get ';
        $this->assertEquals('get', MAX_commonGetPostValueUnslashed('legacy'));
        $_POST['legacy'] = ' post ';
        $this->assertEquals('post', MAX_commonGetPostValueUnslashed('legacy'));
        $_POST['legacy'] = '';
        $this->assertEquals('', MAX_commonGetPostValueUnslashed('legacy'));
        $_POST['legacy'] = '0';
        $this->assertEquals('0', MAX_commonGetPostValueUnslashed('legacy'));
        $_POST['legacy'] = '   ';
        $this->assertEquals('', MAX_commonGetPostValueUnslashed('legacy'));
        $_POST['legacy'] = null;
        $this->assertEquals('get', MAX_commonGetPostValueUnslashed('legacy'));
        $_GET['legacy'] = null;
        $this->assertNull(MAX_commonGetPostValueUnslashed('legacy'));
        $this->assertEquals('default', MAX_commonGetPostValueUnslashed('legacy', ' default '));

        $_POST = $post;
        $_GET = $get;
        $_COOKIE = $cookie;
        $_REQUEST = $request;
    }

    public function test_commonGetValueUnslashed(): void
    {
        $this->assertEquals(' value ', _commonGetValueUnslashed(['legacy' => ' value '], 'legacy'));
        $this->assertEquals('', _commonGetValueUnslashed(['legacy' => ''], 'legacy', 'default'));
        $this->assertEquals(0, _commonGetValueUnslashed(['legacy' => 0], 'legacy', 'default'));
        $this->assertEquals('default', _commonGetValueUnslashed(['legacy' => null], 'legacy', 'default'));
        $this->assertEquals('default', _commonGetValueUnslashed([], 'legacy', 'default'));
        $this->assertNull(_commonGetValueUnslashed([], 'legacy'));
    }

    public function test_MAX_addslashes(): void
    {
        $item = 'ab\'cd';
        MAX_addslashes($item);
        $this->assertEquals('ab\\\'cd', $item);
    }
}
