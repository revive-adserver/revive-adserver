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

use RV\Admin\Install\LicenseText;

/**
 * A class for testing RV\Admin\Install\LicenseText
 *
 * @package    Revive
 * @subpackage TestSuite
 */
class Test_RV_Admin_Install_LicenseText extends UnitTestCase
{
    public function testBlocks()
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

        $this->assertEqual(LicenseText::blocks($text), [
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
        ]);
    }

    public function testTheShippedLicense()
    {
        $aBlocks = LicenseText::blocks(file_get_contents(MAX_PATH . '/LICENSE.txt'));
        $this->assertEqual($aBlocks[0], ['kind' => 'heading', 'text' => 'GNU GENERAL PUBLIC LICENSE']);
        $this->assertEqual(end($aBlocks), ['kind' => 'heading', 'text' => 'END OF TERMS AND CONDITIONS']);

        // Not a word lost
        $words = fn(string $s): array => preg_split('/\s+/', trim($s));
        $this->assertEqual(
            $words(implode(' ', array_column($aBlocks, 'text'))),
            $words(file_get_contents(MAX_PATH . '/LICENSE.txt')),
        );
    }
}
