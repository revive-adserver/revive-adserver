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

namespace RV\Tests\Unit\RV\Dal\Charset;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RV\Dal\Charset\TextRepairer;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/DB/Charset.php';

#[Group('util')]
class TextRepairerTest extends TestCase
{
    public static function textProvider(): array
    {
        $latin1 = static fn (string $text): string => mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        $object = 'a:1:{i:0;O:1:"A":1:{s:1:"b";s:4:"Ã©";}}';

        return [
            'ASCII' => ['Plain', 'Plain'],
            'stored properly' => ['Müller', 'Müller'],
            'stored properly, not in latin1' => ['広告代理店', '広告代理店'],
            'encoded twice' => ['PerchÃ©', 'Perché'],
            'encoded twice, Windows-1252' => ["Å\u{81}Ã³dÅº", 'Łódź'],
            'encoded twice, ISO-8859-1' => [$latin1('広告代理店'), '広告代理店'],
            'both in the same value' => ['é PerchÃ©', 'é Perché'],
            'encoded twice, next to text not in latin1' => ['広告 PerchÃ©', '広告 PerchÃ©'],
            'Windows-1252 read as ISO-8859-1' => ["10 \u{80} \u{93}x\u{94}", '10 € “x”'],
            'serialized properly' => [serialize(['Müller', null, 1.5]), serialize(['Müller', null, 1.5])],
            'serialized, then encoded twice' => [$latin1(serialize(['è' => 'Perché'])), serialize(['è' => 'Perché'])],
            'serialized latin1' => ['a:1:{i:0;s:1:"à";}', serialize(['à'])],
            'encoded twice, then serialized' => [serialize(['a' => ['PerchÃ©', null]]), serialize(['a' => ['Perché', null]])],
            'serialized, with keys that would become the same' => [serialize(['Perché' => 1, 'PerchÃ©' => 2]), serialize(['Perché' => 1, 'PerchÃ©' => 2])],
            'serialized objects' => [$object, $object],
        ];
    }

    #[DataProvider('textProvider')]
    public function testRepair(string $text, string $expected): void
    {
        $this->assertSame($expected, TextRepairer::repair($text));
        $this->assertSame($expected, TextRepairer::repair($expected));
    }
}
