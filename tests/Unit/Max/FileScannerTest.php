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
/**
 * @package    Max
 * @subpackage TestSuite
 */

namespace RV\Tests\Unit\Max;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use MAX_FileScanner;

require_once MAX_PATH . '/lib/max/FileScanner.php';
define('MAX_FILE_TEST_DIR', MAX_PATH . '/lib/max/Plugin/tests/testdir');
#[Group('util')]
class FileScannerTest extends TestCase
{
    public function testFileScanner(): void
    {
        $fs = new MAX_FileScanner();

        $this->assertEquals('php', $fs->getFileExtension('test.php'));

        $fs->addFileTypes(['php', 'inc']);
        $this->assertEquals(true, $fs->isAllowedFile('test.php'));
        $this->assertEquals(true, $fs->isAllowedFile('test.inc'));

        $this->assertEquals([], $fs->getAllFiles());
        $fs->addFile('test.php');
        $this->assertEquals(['test.php'], $fs->getAllFiles());
        $fs->addFile('test2.plugin.php');
        $this->assertEquals(['test.php', 'test2.plugin.php'], $fs->getAllFiles());
        $fs->addFile('test.inc');
        $this->assertEquals(['test.inc', 'test.php', 'test2.plugin.php'], $fs->getAllFiles());
        $fs->addFile('test.gif');
        $this->assertEquals(['test.inc', 'test.php', 'test2.plugin.php'], $fs->getAllFiles());
    }

    public function testAddDir(): void
    {
        $fs = new MAX_FileScanner();
        $fs->addFileTypes(['php', 'inc']);
        $fs->addDir(MAX_FILE_TEST_DIR);
        $this->assertEquals(
            [
                MAX_FILE_TEST_DIR . '/test.inc',
                MAX_FILE_TEST_DIR . '/test.plugin.php',
            ],
            $fs->getAllFiles(),
        );

        $fs->reset();
        $fs->addDir(MAX_FILE_TEST_DIR, $recursive = true);
        $this->assertEquals(
            [
                MAX_FILE_TEST_DIR . '/_lang/en.php',
                MAX_FILE_TEST_DIR . '/_lang/pl.php',
                MAX_FILE_TEST_DIR . '/subdir/test2.plugin.php',
                MAX_FILE_TEST_DIR . '/test.inc',
                MAX_FILE_TEST_DIR . '/test.plugin.php',
            ],
            $fs->getAllFiles(),
        );
    }

    public function testFileMaskAndSubdir(): void
    {
        $fs = new MAX_FileScanner();
        $fs->addFileTypes(['php', 'inc']);
        $fs->setFileMask('#^.*/([a-zA-Z0-9\-_]*)\.plugin\.php$#');
        $fs->addDir(MAX_FILE_TEST_DIR);
        $this->assertEquals([MAX_FILE_TEST_DIR . '/test.plugin.php'], $fs->getAllFiles());
    }
}
