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

namespace RV\Tests\Unit\OX\Plugin;

use OX_ParserBase;
use PEAR;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once LIB_PATH . '/Plugin/ParserBase.php';

/**
 * A class for testing the OX_ParserBase class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class ParserBaseTest extends TestCase
{
    public function testParseEmpty(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupEmpty.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserBase();
        $this->assertInstanceOf(OX_ParserBase::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals('', $aPlugin['name']);
        $this->assertEquals('', $aPlugin['creationdate']);
        $this->assertEquals('', $aPlugin['author']);
        $this->assertEquals('', $aPlugin['authoremail']);
        $this->assertEquals('', $aPlugin['authorurl']);
        $this->assertEquals('', $aPlugin['license']);
        $this->assertEquals('', $aPlugin['description']);
        $this->assertEquals('', $aPlugin['version']);
        $this->assertEquals('', $aPlugin['extends']);

        $this->assertEquals(0, count($aPlugin['install']['syscheck']['depends']));
        $this->assertEquals(0, count($aPlugin['install']['syscheck']['php']));
        $this->assertEquals(0, count($aPlugin['install']['syscheck']['dbms']));
        $this->assertEquals(0, count($aPlugin['install']['files']));
        $this->assertEquals('', $aPlugin['install']['prescript']);
        $this->assertEquals('', $aPlugin['install']['postscript']);
        $this->assertEquals('', $aPlugin['uninstall']['prescript']);
        $this->assertEquals('', $aPlugin['uninstall']['postscript']);
    }

    public function testParsePartial(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupPartial.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserBase();
        $this->assertInstanceOf(OX_ParserBase::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals('testParse', $aPlugin['name']);
        $this->assertEquals('2008-04-01', $aPlugin['creationdate']);
        $this->assertEquals('Test Author', $aPlugin['author']);
        $this->assertEquals('test@example.org', $aPlugin['authoremail']);
        $this->assertEquals('http://www.openx.org', $aPlugin['authorurl']);
        $this->assertEquals('license.txt', $aPlugin['license']);
        $this->assertEquals('Test Parse Partial', $aPlugin['description']);
        $this->assertEquals('0.0.1-test-RC1', $aPlugin['version']);
        $this->assertEquals('admin', $aPlugin['extends']);

        $this->assertEquals(1, count($aPlugin['install']['syscheck']['depends']));
        $this->assertEquals('testPlugin', $aPlugin['install']['syscheck']['depends']['0']['name']);
        $this->assertEquals('1.0', $aPlugin['install']['syscheck']['depends']['0']['version']);

        $this->assertEquals(0, count($aPlugin['install']['syscheck']['php']));

        $this->assertEquals(3, count($aPlugin['install']['files']));
        $this->assertEquals('testFile1.html', $aPlugin['install']['files'][0]['name']);
        $this->assertEquals('{ADMINPATH}/templates/', $aPlugin['install']['files'][0]['path']);
        $this->assertEquals('testFile2.jpg', $aPlugin['install']['files'][1]['name']);
        $this->assertEquals('{ADMINPATH}/images/', $aPlugin['install']['files'][1]['path']);
        $this->assertEquals('testFile3.php', $aPlugin['install']['files'][2]['name']);
        $this->assertEquals('{ADMINPATH}/', $aPlugin['install']['files'][2]['path']);

        $this->assertEquals(0, count($aPlugin['install']['syscheck']['dbms']));

        $this->assertEquals('prescript_install_testParse.php', $aPlugin['install']['prescript']);
        $this->assertEquals('postscript_install_testParse.php', $aPlugin['install']['postscript']);
    }

    public function testParseFull(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupFull.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserBase();
        $this->assertInstanceOf(OX_ParserBase::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals('testParse', $aPlugin['name']);
        $this->assertEquals('2008-04-01', $aPlugin['creationdate']);
        $this->assertEquals('Test Author', $aPlugin['author']);
        $this->assertEquals('test@example.org', $aPlugin['authoremail']);
        $this->assertEquals('http://www.openx.org', $aPlugin['authorurl']);
        $this->assertEquals('license.txt', $aPlugin['license']);
        $this->assertEquals('Test Parse Full', $aPlugin['description']);
        $this->assertEquals('0.0.1-test-RC2', $aPlugin['version']);
        $this->assertEquals('admin', $aPlugin['extends']);
        $this->assertEquals('2.7', $aPlugin['oxversion']);

        $this->assertEquals(1, count($aPlugin['install']['syscheck']['depends']));
        $this->assertEquals('testPlugin', $aPlugin['install']['syscheck']['depends']['0']['name']);
        $this->assertEquals('1.0', $aPlugin['install']['syscheck']['depends']['0']['version']);

        $this->assertEquals(2, count($aPlugin['install']['syscheck']['php']));
        $this->assertEquals('phpini1', $aPlugin['install']['syscheck']['php'][0]['name']);
        $this->assertEquals('phpval1', $aPlugin['install']['syscheck']['php'][0]['value']);
        $this->assertEquals('phpini2', $aPlugin['install']['syscheck']['php'][1]['name']);
        $this->assertEquals('phpval2', $aPlugin['install']['syscheck']['php'][1]['value']);

        $this->assertEquals(3, count($aPlugin['install']['files']));
        $this->assertEquals('testFile1.html', $aPlugin['install']['files'][0]['name']);
        $this->assertEquals('{ADMINPATH}/templates/', $aPlugin['install']['files'][0]['path']);
        $this->assertEquals('testFile2.jpg', $aPlugin['install']['files'][1]['name']);
        $this->assertEquals('{ADMINPATH}/images/', $aPlugin['install']['files'][1]['path']);
        $this->assertEquals('testFile3.php', $aPlugin['install']['files'][2]['name']);
        $this->assertEquals('{ADMINPATH}/', $aPlugin['install']['files'][2]['path']);

        $this->assertEquals(2, count($aPlugin['install']['syscheck']['dbms']));
        $this->assertEquals('mysqli', $aPlugin['install']['syscheck']['dbms'][0]['name']);
        $this->assertEquals(1, $aPlugin['install']['syscheck']['dbms'][0]['supported']);
        $this->assertEquals('pgsql', $aPlugin['install']['syscheck']['dbms'][1]['name']);
        $this->assertEquals(0, $aPlugin['install']['syscheck']['dbms'][1]['supported']);

        $this->assertEquals('prescript_install_testParse.php', $aPlugin['install']['prescript']);
        $this->assertEquals('postscript_install_testParse.php', $aPlugin['install']['postscript']);

        $this->assertEquals('prescript_uninstall_testParse.php', $aPlugin['uninstall']['prescript']);
        $this->assertEquals('postscript_uninstall_testParse.php', $aPlugin['uninstall']['postscript']);
    }

    /**
     * Test that cdata values > 4096 bytes parse correctly
     *
     */
    public function testParseLong(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupLong.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserBase();
        $this->assertInstanceOf(OX_ParserBase::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals('testParse', $aPlugin['name']);
        $this->assertEquals('2009-04-28', $aPlugin['creationdate']);
        $this->assertEquals('Test Author', $aPlugin['author']);
        $this->assertEquals('test@example.org', $aPlugin['authoremail']);
        $this->assertEquals('http://www.openx.org', $aPlugin['authorurl']);
        $this->assertEquals('license.txt', $aPlugin['license']);
        $this->assertEquals('Test Parse Long', $aPlugin['description']);
        $this->assertEquals('0.0.1-test-RC2', $aPlugin['version']);
        $this->assertEquals('admin', $aPlugin['extends']);
        $this->assertEquals('2.7', $aPlugin['oxversion']);

        $this->assertEquals(1, count($aPlugin['install']['files']));
        $this->assertEquals(5653, strlen($aPlugin['install']['files'][0]['name']));
        $this->assertEquals('{ADMINPATH}/templates/', $aPlugin['install']['files'][0]['path']);

        $this->assertEquals(5489, strlen($aPlugin['install']['prescript']));
        $this->assertEquals(5489, strlen($aPlugin['install']['postscript']));

        $this->assertEquals(5497, strlen($aPlugin['uninstall']['prescript']));
        $this->assertEquals(5497, strlen($aPlugin['uninstall']['postscript']));

        $this->assertIsArray($aPlugin['allfiles']);
        $this->assertEquals(5, count($aPlugin['allfiles']));
        $this->assertEquals(5653, strlen($aPlugin['allfiles'][0]['name']));
        $this->assertEquals(5489, strlen($aPlugin['allfiles'][1]['name']));
        $this->assertEquals(5489, strlen($aPlugin['allfiles'][2]['name']));
        $this->assertEquals(5497, strlen($aPlugin['allfiles'][3]['name']));
        $this->assertEquals(5497, strlen($aPlugin['allfiles'][4]['name']));
    }

    private function assertStructure(array $aPlugin): void
    {
        $this->assertTrue(array_key_exists('name', $aPlugin), 'array key not found [name]');
        $this->assertTrue(array_key_exists('creationdate', $aPlugin), 'array key not found [creationdate]');
        $this->assertTrue(array_key_exists('author', $aPlugin), 'array key not found [author]');
        $this->assertTrue(array_key_exists('authoremail', $aPlugin), 'array key not found [authoremail]');
        $this->assertTrue(array_key_exists('authorurl', $aPlugin), 'array key not found [authorurl]');
        $this->assertTrue(array_key_exists('license', $aPlugin), 'array key not found [license]');
        $this->assertTrue(array_key_exists('description', $aPlugin), 'array key not found [description]');
        $this->assertTrue(array_key_exists('version', $aPlugin), 'array key not found [version]');
        $this->assertTrue(array_key_exists('oxversion', $aPlugin), 'array key not found [oxversion]');
        $this->assertTrue(array_key_exists('extends', $aPlugin), 'array key not found [extends]');
        $this->assertTrue(array_key_exists('install', $aPlugin), 'array key not found [install]');
        $this->assertTrue(array_key_exists('upgrade', $aPlugin), 'array key not found [upgrade]');
        $this->assertTrue(array_key_exists('uninstall', $aPlugin), 'array key not found [uninstall]');
        $this->assertTrue(array_key_exists('syscheck', $aPlugin['install']), 'array key not found [install][syscheck]');
        $this->assertTrue(array_key_exists('depends', $aPlugin['install']['syscheck']), 'array key not found [install][syscheck][depends]');
        $this->assertTrue(array_key_exists('php', $aPlugin['install']['syscheck']), 'array key not found [install][syscheck][php]');
        $this->assertTrue(array_key_exists('dbms', $aPlugin['install']['syscheck']), 'array key not found [install][syscheck][dbms]');
        $this->assertTrue(array_key_exists('conf', $aPlugin['install']), 'array key not found [conf]');
        $this->assertTrue(array_key_exists('files', $aPlugin['install']), 'array key not found [install][files]');

        $this->assertTrue(array_key_exists('prescript', $aPlugin['install']), 'array key not found [install][prescript]');
        $this->assertTrue(array_key_exists('postscript', $aPlugin['install']), 'array key not found [install][postscript]');

        $this->assertTrue(array_key_exists('prescript', $aPlugin['uninstall']), 'array key not found [uninstall][prescript]');
        $this->assertTrue(array_key_exists('postscript', $aPlugin['uninstall']), 'array key not found [uninstall][postscript]');
    }
}
