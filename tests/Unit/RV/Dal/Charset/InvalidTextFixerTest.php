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
use RV\Dal\Charset\InvalidTextFixer;
use RV\Tests\TestCase;

require_once MAX_PATH . '/lib/OA/DB/Charset.php';

#[Group('util')]
class InvalidTextFixerTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string, 2?: int}>
     */
    public static function textProvider(): array
    {
        return [
            'ASCII' => ['Plain', 'Plain'],
            'UTF-8' => ['Perché 某 🚀', 'Perché 某 🚀'],
            'latin1' => ["Perch\xE9", 'Perché'],
            'Windows-1252' => ["\x80 100 \x93quoted\x94", '€ 100 “quoted”'],
            'undefined in Windows-1252' => ["a\x81b", "a\u{81}b"],
            'both' => ["Perché \xE0 某", 'Perché à 某'],
            'shorter than the column' => ["cut \xE6\x9F", "cut æŸ", 10],
            'cut by the column' => ["cut \xE6\x9F", 'cut ', 6],
            'cut 4 bytes character' => ["ab\xF0\x9F\x9A", 'ab', 5],
            'serialized' => [
                serialize(['name' => "Perch\xE9", "\xE0" => [1, true, null, 'Łódź']]),
                serialize(['name' => 'Perché', 'à' => [1, true, null, 'Łódź']]),
            ],
            'serialized, with keys that would become the same' => [serialize(['Perché' => 1, "Perch\xE9" => 2]), null],
            'serialized object' => ['O:8:"stdClass":1:{s:1:"a";s:1:"' . "\xE9" . '";}', null],
            'broken serialized data' => ['a:1:{i:0;s:9:"' . "\xE9", 'a:1:{i:0;s:9:"é'],
        ];
    }

    #[DataProvider('textProvider')]
    public function testFix(string $text, ?string $expected, ?int $maxLength = null): void
    {
        $this->assertSame($expected, InvalidTextFixer::fix($text, $maxLength));
    }

    public function testFixLongText(): void
    {
        $this->assertSame(str_repeat('某', 500000) . 'é', InvalidTextFixer::fix(str_repeat('某', 500000) . "\xE9"));
    }
}
