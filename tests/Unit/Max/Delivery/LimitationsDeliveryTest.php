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

require_once MAX_PATH . '/lib/max/Delivery/limitations.delivery.php';
/**
 * A class for testing the limitations.delivery.php functions.
 *
 * @package    MaxDelivery
 * @subpackage TestSuite
 */
#[Group('del')]
class LimitationsDeliveryTest extends TestCase
{
    public function test_MAX_limitationsMatchArray(): void
    {
        $this->assertTrue((bool) MAX_limitationsMatchArray('browser', 'IE', '==', ['browser' => 'IE']));
        $this->assertFalse((bool) MAX_limitationsMatchArray('browser', 'IE,NS,FF', '==', ['browser' => 'IE']));
        $this->assertFalse((bool) MAX_limitationsMatchArray('browser', '', '=~', ['browser' => 'IE']));
        $this->assertTrue((bool) MAX_limitationsMatchArray('browser', 'IE,NS,FF', '=~', ['browser' => 'IE']));
        $this->assertTrue((bool) MAX_limitationsMatchArray('browser', 'IE', '=~', ['browser' => 'IE']));
        $this->assertFalse((bool) MAX_limitationsMatchArray('browser', 'IE,NS,FF', '!~', ['browser' => 'IE']));
        $this->assertTrue((bool) MAX_limitationsMatchArray('browser', 'NS,FF', '!~', ['browser' => 'IE']));
        $this->assertTrue((bool) MAX_limitationsMatchArray('browser', '', '!~', ['browser' => 'IE']));
        $this->assertTrue((bool) MAX_limitationsMatchArray('browser', 'NS,FF', '!~', []));
        $GLOBALS['_MAX']['CLIENT']['browser'] = 'FF';
        $this->assertFalse((bool) MAX_limitationsMatchArray('browser', 'NS,FF', '!~', []));
    }

    public function test_MAX_limitationsMatchString(): void
    {
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', 'MS', '==', ['organisation' => 'MS']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', 'Google', '==', ['organisation' => 'MS']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', 'MSa', '==', ['organisation' => 'MS']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', 'MSa', '!=', ['organisation' => 'MS']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', 'MS', '!=', ['organisation' => 'MS']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', 'MS', '=~', ['organisation' => 'yyMSyy']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', 'MS', '=~', ['organisation' => 'MSyy']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', 'MS', '=~', ['organisation' => 'yyMS']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', 'MSee', '=~', ['organisation' => 'yyMSyy']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', 'MS', '!~', ['organisation' => 'MSyy']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', 'MSa', '!~', ['organisation' => 'MSyy']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', '[a-z0-9]*pl', '=x', ['organisation' => 'pl']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', '[a-z0-9]*pl', '=x', ['organisation' => 'blabla81234pl']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', '[a-z0-9]*pl$', '=x', ['organisation' => 'blabla81234pldd']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', '^A[a-z0-9]*pl$', '=x', ['organisation' => 'Ablabla81234pl']));
        $this->assertTrue((bool) MAX_limitationsMatchString('organisation', '#', '=x', ['organisation' => 'blablah#blabblah']));
        $this->assertFalse((bool) MAX_limitationsMatchString('organisation', '^A[a-z0-9]*pl$', '!x', ['organisation' => 'Ablabla81234pl']));

        $GLOBALS['_MAX']['CLIENT']['ua'] = 'mozilla/5.0 (x11; u; linux i686; en-us; rv:1.8.0.7) gecko/20060915 centos/1.5.0.7-0.1.el4.centos4 firefox/1.5.0.7 pango-text';
        $this->assertTrue((bool) MAX_limitationsMatchString('ua', 'x11;', '=~'));
    }

    public function test_MAX_limitationsMatchString_LongRegexp(): void
    {
        // No "|" at all, or none after the middle: it can't be split
        foreach ([str_repeat('a', 10000), 'foo|' . str_repeat('a', 10000)] as $limitation) {
            $this->assertFalse(MAX_limitationsMatchString('organisation', $limitation, '=x', ['organisation' => 'bar']));
            $this->assertTrue(MAX_limitationsMatchString('organisation', $limitation, '!x', ['organisation' => 'bar']));
            $this->assertTrue(MAX_limitationsMatchString('organisation', $limitation, '=x', ['organisation' => str_repeat('a', 10000)]));
        }
        $this->assertTrue(MAX_limitationsMatchString('organisation', $limitation, '=x', ['organisation' => 'foo']));

        // Split in two halves
        $limitation = 'foo|' . str_repeat('a', 10000) . '|baz';
        $this->assertTrue(MAX_limitationsMatchString('organisation', $limitation, '=x', ['organisation' => 'foo']));
        $this->assertTrue(MAX_limitationsMatchString('organisation', $limitation, '=x', ['organisation' => 'baz']));
        $this->assertFalse(MAX_limitationsMatchString('organisation', $limitation, '=x', ['organisation' => 'bar']));
    }

    public function testMax_limitationsGetPreprocessedString(): void
    {
        $this->assertEquals('abcdefg', MAX_limitationsGetPreprocessedString('abcdefg'));
        $this->assertEquals('abcdefg', MAX_limitationsGetPreprocessedString('AbCdefg'));
        $this->assertEquals('abcdefg', MAX_limitationsGetPreprocessedString(' AbCdefg '));
        $this->assertEquals('abc\\d\'efg', MAX_limitationsGetPreprocessedString(' AbC\\d\'efg '));
    }

    public function testMax_limitationsGetAFromS(): void
    {
        $this->assertEquals(['ab', 'cd', 'ef'], MAX_limitationsGetAFromS('ab,cd,ef'));
        $this->assertEquals([], MAX_limitationsGetAFromS(''));
        $this->assertEquals([], MAX_limitationsGetAFromS(null));
    }

    public function testMax_limitationsGetSFromA(): void
    {
        $this->assertEquals('ab,cd,ef', MAX_limitationsGetSFromA(['ab', 'cd', 'ef']));
        $this->assertEquals('', MAX_limitationsGetSFromA([]));
        $this->assertEquals('', MAX_limitationsGetSFromA(null));
    }

    public function test_getSRegexpDelimited(): void
    {
        $this->assertEquals('#blablah#', _getSRegexpDelimited('blablah'));
        $this->assertEquals('#bla\\#blah#', _getSRegexpDelimited('bla#blah'));
    }
}
