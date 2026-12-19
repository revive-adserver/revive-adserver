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

require_once MAX_PATH . '/lib/max/other/lib-io.inc.php';
#[Group('mol')]
class LibIoTest extends TestCase
{
    public function test_phpAds_registerGlobalUnslashed(): void
    {
        unset($GLOBALS['foo']);

        phpAds_registerGlobalUnslashed('foo');
        $this->assertNull($GLOBALS['foo']);

        $_GET['foo'] = 'bar';
        phpAds_registerGlobalUnslashed('foo');
        $this->assertEquals('bar', $GLOBALS['foo']);

        $_POST['foo'] = 'baz';
        phpAds_registerGlobalUnslashed('foo');
        $this->assertEquals('baz', $GLOBALS['foo']);

        unset($GLOBALS['foo']);
    }
}
