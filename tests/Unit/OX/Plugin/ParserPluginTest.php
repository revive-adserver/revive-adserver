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

use OX_ParserPlugin;
use PEAR;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once LIB_PATH . '/Plugin/ParserPlugin.php';

/**
 * A class for testing the ParserPackage class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class ParserPluginTest extends TestCase
{
    public function testParseEmpty(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParsePluginEmpty.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserPlugin();
        $this->assertInstanceOf(OX_ParserPlugin::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals(0, count($aPlugin['install']['contents']));
    }

    public function testParseFull(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParsePluginFull.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserPlugin();
        $this->assertInstanceOf(OX_ParserPlugin::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);
        $this->assertEquals('0.0.1-test-RC1', $aPlugin['version']);

        $this->assertEquals(2, count($aPlugin['install']['contents']));
        $this->assertEquals('testPlugin1', $aPlugin['install']['contents'][1]['name']);
        $this->assertEquals('testPlugin2', $aPlugin['install']['contents'][2]['name']);

        $this->assertEquals(2, count($aPlugin['allfiles']));
        $this->assertEquals('testParsePackage.xml', $aPlugin['allfiles'][0]['name']);
        $this->assertEquals(OX_PLUGIN_PLUGINPATH, $aPlugin['allfiles'][0]['path']);
        $this->assertEquals('testParsePackage.readme.txt', $aPlugin['allfiles'][1]['name']);
        $this->assertEquals(OX_PLUGIN_PLUGINPATH, $aPlugin['allfiles'][1]['path']);
    }

    private function assertStructure(array $aPlugin): void
    {
        $this->assertTrue(array_key_exists('contents', $aPlugin['install']), 'array key not found [install][contents]');
    }
}
