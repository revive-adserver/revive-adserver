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

namespace RV\Tests\Unit;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use RuntimeException;

require_once MAX_PATH . '/init-parse.php';
#[Group('lib')]
class InitTest extends TestCase
{
    private const PATH = MAX_PATH . '/lib/tests/data';

    public function test_initParseOk(): void
    {
        $this->assertEquals(['database' => ['password' => 'hi* asd=#!!"£$%&/()']], parseIniFile(self::PATH, 'ok'));
    }

    public function test_initParseMalformed(): void
    {
        $this->expectException(RuntimeException::class);
        $this->assertNotEquals([], parseIniFile(self::PATH, 'malformed'));
    }
}
