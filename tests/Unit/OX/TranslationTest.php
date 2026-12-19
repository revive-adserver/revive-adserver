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

namespace RV\Tests\Unit\OX;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use OX_Translation;

require_once MAX_PATH . '/lib/OX/Translation.php';
/**
 * A class for testing the OX_Translation class.
 *
 * @package    OpenX
 * @subpackage TestSuite
 */
#[Group('cor')]
class TranslationTest extends TestCase
{
    /**
     * A method to test the core translation system using the strKey mechanism
     */
    public function testCoreTranslateByKey(): void
    {
        $GLOBALS['strTestString'] = 'Test string';

        $oTrans = new OX_Translation();
        $source = 'TestString';
        $expected = 'Test string';
        $translation = $oTrans->translate($source);

        $this->assertEquals($expected, $translation);
    }

    /**
     * If no strKey exists, then the string should be returned unchanged
     *
     */
    public function testCoreTranslateByPlainString(): void
    {
        unset($GLOBALS['strTestString']);

        $oTrans = new OX_Translation();
        $source = 'TestString';
        $expected = 'TestString';
        $translation = $oTrans->translate($source);

        $this->assertEquals($expected, $translation);
    }

    /**
     * If an array of substitution values is provided, they should be replaced in order
     *
     */
    public function testCoreTranslateBySubstitutedString(): void
    {
        $GLOBALS['strTestString'] = 'Test %s string';

        $oTrans = new OX_Translation();
        $source = 'TestString';
        $aValues = ['test'];
        $expected = 'Test test string';
        $translation = $oTrans->translate($source, $aValues);

        $this->assertEquals($expected, $translation);

        $GLOBALS['strTestString'] = 'Test %s string %d times';

        $oTrans = new OX_Translation();
        $source = 'TestString';
        $aValues = ['test', 10];
        $expected = 'Test test string 10 times';
        $translation = $oTrans->translate($source, $aValues);

        $this->assertEquals($expected, $translation);
    }

    public function testPluginTranslationByPlainString(): void
    {
        $transPath = '/tests/data/_lang';
        $GLOBALS['_MAX']['PREF']['language'] = 'en';

        $oTrans = new OX_Translation($transPath);

        // Make sure the translation resource loaded correctly
        $this->assertNotNull($oTrans->zTrans);

        // Translation by "key"
        $result = $oTrans->translate('TestString');
        $expected = 'This is a test string';
        $this->assertEquals($expected, $result);

        // Translation by "string"
        $expected = 'This is the translation of "another string"';
        $result = $oTrans->translate('This is another test string');
        $this->assertEquals($expected, $result);

        // Translation of not-present "string/key"
        $expected = 'This string doesn\'t exist in the source po file';
        $result = $oTrans->translate('This string doesn\'t exist in the source po file');
        $this->assertEquals($expected, $result);

        // Translation of a translated string that contains substitutions
        $expected = 'This is a test frog with a 3 number in it';
        $result = $oTrans->translate('This is a test %s with a %d number in it', ['frog', 3]);
        $this->assertEquals($expected, $result);
    }
}
