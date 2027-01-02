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

namespace RV\Tests\Unit\RV\Admin\Install;

use PHPUnit\Framework\Attributes\Group;
use RV\Admin\Install\LicenseText;
use RV\Tests\TestCase;

/**
 * A class for testing RV\Admin\Install\LicenseText
 *
 * @package    Revive
 * @subpackage TestSuite
 */
#[Group('cor')]
class LicenseTextTest extends TestCase
{
    public function testBlocks(): void
    {
        $text = <<<'TXT'
                    THE LICENSE
                       Version 1

 Copyright (C) Somebody
                       Some Street, Some Town
Everyone may copy it.

                            Preamble

  The first paragraph, wrapped
on two lines.
                    THE LICENSE
   TERMS AND CONDITIONS

  0. A clause
in plain text.

    a) An item
    of the clause.

  1. A CLAUSE IN
CAPITALS.

                     END
TXT;

        $this->assertEquals(
            [
                ['kind' => 'heading', 'text' => 'THE LICENSE'],
                ['kind' => 'centered', 'text' => 'Version 1'],
                ['kind' => 'paragraph', 'text' => 'Copyright (C) Somebody Some Street, Some Town Everyone may copy it.'],
                ['kind' => 'heading', 'text' => 'Preamble'],
                ['kind' => 'paragraph', 'text' => 'The first paragraph, wrapped on two lines.'],
                ['kind' => 'heading', 'text' => "THE LICENSE\nTERMS AND CONDITIONS"],
                ['kind' => 'paragraph', 'text' => '0. A clause in plain text.'],
                ['kind' => 'indented', 'text' => 'a) An item of the clause.'],
                ['kind' => 'paragraph', 'text' => '1. A CLAUSE IN CAPITALS.'],
                ['kind' => 'heading', 'text' => 'END'],
            ],
            LicenseText::blocks($text),
        );
    }

    public function testTheShippedLicense(): void
    {
        $aBlocks = LicenseText::blocks(file_get_contents(MAX_PATH . '/LICENSE.txt'));
        $this->assertEquals(['kind' => 'heading', 'text' => 'GNU GENERAL PUBLIC LICENSE'], $aBlocks[0]);
        $this->assertEquals(['kind' => 'heading', 'text' => 'END OF TERMS AND CONDITIONS'], end($aBlocks));

        // Not a word lost
        $words = fn (string $s): array => preg_split('/\s+/', trim($s));
        $this->assertEquals(
            $words(implode(' ', array_column($aBlocks, 'text'))),
            $words(file_get_contents(MAX_PATH . '/LICENSE.txt')),
        );
    }
}
