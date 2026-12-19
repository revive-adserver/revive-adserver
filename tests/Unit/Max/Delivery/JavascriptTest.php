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

require_once MAX_PATH . '/lib/max/Delivery/javascript.php';
/**
 * A class for testing the javascript.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class JavascriptTest extends TestCase
{
    /**
     * This function takes some HTML, and generates JavaScript document.write() code
     * to output that HTML via JavaScript
     *
     * @param string  $string   The string to be converted
     * @param string  $varName  The JS variable name to store the output in
     * @param boolean $output   Should there be a document.write to output the code?
     *
     * @return string   The JS-ified string
     */
    public function test_MAX_javascriptToHTML(): void
    {
        $string = '<div>write this to document/div>';
        $varName = 'myVar';
        $output = true;
        $return = MAX_javascriptToHTML($string, $varName, $output);
        $result = str_replace("\r", '', 'var myVar = \'\';
myVar += "<"+"div>write this to document/div>\n";
document.write(myVar);
');
        $this->assertEquals($return, $result);
    }

    public function test_MAX_javascriptEncodeString(): void
    {
        $this->assertEquals('Header 728x90', MAX_javascriptEncodeString('Header 728x90'));
        $this->assertEquals('Bob\\x27s \\x22zone\\x22', MAX_javascriptEncodeString('Bob\'s "zone"'));
        $this->assertEquals('\\x3C/script\\x3E\\x0A', MAX_javascriptEncodeString("</script>\n"));
        $this->assertEquals("caf\xC3\xA9", MAX_javascriptEncodeString("caf\xC3\xA9"));

        // A multi-byte lead byte can only swallow the backslash of an escape, never expose a quote
        $encoded = MAX_javascriptEncodeString("\xBF'];alert(1);//");
        $this->assertEquals("\xBF\\x27];alert(1);//", $encoded);
        $this->assertFalse((bool) strpbrk($encoded, "'\"<>"));
    }
}
