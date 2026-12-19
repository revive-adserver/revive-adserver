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

use OX_ParserComponentGroup;
use PEAR;
use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;

require_once LIB_PATH . '/Plugin/ParserComponentGroup.php';

/**
 * A class for testing the OX_ParserComponentGroup class.
 *
 * @package Plugins
 * @subpackage TestSuite
 */
#[Group('plg')]
class ParserComponentGroupTest extends TestCase
{
    public function testParseEmpty(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupEmpty.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserComponentGroup();
        $this->assertInstanceOf(OX_ParserComponentGroup::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals(0, count($aPlugin['install']['conf']['settings']));
        $this->assertEquals(0, count($aPlugin['install']['conf']['preferences']));
        $this->assertEquals(4, count($aPlugin['install']['schema']));
        $this->assertEquals('', $aPlugin['install']['schema']['mdb2schema']);
        $this->assertEquals('', $aPlugin['install']['schema']['dboschema']);
        $this->assertEquals('', $aPlugin['install']['schema']['dbolinks']);
        $this->assertEquals(0, count($aPlugin['install']['schema']['dataobjects']));
    }

    public function testParsePartial(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupPartial.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserComponentGroup();
        $this->assertInstanceOf(OX_ParserComponentGroup::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);

        $this->assertEquals('0.0.1-test-RC1', $aPlugin['version']);
        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]));
        $this->assertEquals('main-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['insertafter']);
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['index']);
        $this->assertEquals('path_to_test_plugin/index.php', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['link']);
        $this->assertEquals('Test Menu Index', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['value']);

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]));
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['addto']);
        $this->assertEquals('test-menu-1', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['index']);
        $this->assertEquals('path_to_test_plugin/page.php?action=1', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['link']);
        $this->assertEquals('Test Page 1', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['value']);

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]));
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['addto']);
        $this->assertEquals('test-menu-2', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['index']);
        $this->assertEquals('path_to_test_plugin/page.php?action=2', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['link']);
        $this->assertEquals('Test Page 2', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['value']);

        $this->assertEquals(0, count($aPlugin['install']['conf']['settings']));
        $this->assertEquals(0, count($aPlugin['install']['conf']['preferences']));

        $this->assertEquals(4, count($aPlugin['install']['schema']));
        $this->assertEquals('', $aPlugin['install']['schema']['mdb2schema']);
        $this->assertEquals('', $aPlugin['install']['schema']['dboschema']);
        $this->assertEquals('', $aPlugin['install']['schema']['dbolinks']);
        $this->assertEquals(0, count($aPlugin['install']['schema']['dataobjects']));

        $this->assertEquals('prescript_install_testParse.php', $aPlugin['install']['prescript']);
        $this->assertEquals('postscript_install_testParse.php', $aPlugin['install']['postscript']);

        $this->assertEquals(6, count($aPlugin['allfiles']));
        $this->assertEquals('testParse.xml', $aPlugin['allfiles'][0]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/', $aPlugin['allfiles'][0]['path']);
        $this->assertEquals('testFile1.html', $aPlugin['allfiles'][1]['name']);
        $this->assertEquals(OX_PLUGIN_ADMINPATH . '/templates/', $aPlugin['allfiles'][1]['path']);
        $this->assertEquals('testFile2.jpg', $aPlugin['allfiles'][2]['name']);
        $this->assertEquals(OX_PLUGIN_ADMINPATH . '/images/', $aPlugin['allfiles'][2]['path']);
        $this->assertEquals('testFile3.php', $aPlugin['allfiles'][3]['name']);
        $this->assertEquals(OX_PLUGIN_ADMINPATH . '/', $aPlugin['allfiles'][3]['path']);
        $this->assertEquals('prescript_install_testParse.php', $aPlugin['allfiles'][4]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][4]['path']);
        $this->assertEquals('postscript_install_testParse.php', $aPlugin['allfiles'][5]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][5]['path']);
    }

    public function testParseFull(): void
    {
        $file = LIB_PATH . '/Plugin/tests/data/testParseGroupFull.xml';
        $this->assertFileExists($file);
        $oParser = new OX_ParserComponentGroup();
        $this->assertInstanceOf(OX_ParserComponentGroup::class, $oParser);
        $result = $oParser->setInputFile($file);
        $this->assertFalse((bool) PEAR::isError($result));
        $result = $oParser->parse();
        $this->assertFalse((bool) PEAR::isError($result));
        $this->assertFalse((bool) PEAR::isError($oParser->error));
        $this->assertIsArray($oParser->aPlugin);

        $aPlugin = $oParser->aPlugin;

        $this->assertStructure($aPlugin);
        $this->assertEquals('0.0.1-test-RC2', $aPlugin['version']);
        $this->assertEquals(3, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN]));

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]));
        $this->assertEquals('main-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['insertafter']);
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['index']);
        $this->assertEquals('path_to_test_plugin/index.php', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['link']);
        $this->assertEquals('Test Menu Index Admin', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][0]['value']);

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]));
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['addto']);
        $this->assertEquals('test-menu-1', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['index']);
        $this->assertEquals('path_to_test_plugin/page.php?action=1', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['link']);
        $this->assertEquals('Test Page 1 Admin', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][1]['value']);

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]));
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['addto']);
        $this->assertEquals('test-menu-2', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['index']);
        $this->assertEquals('path_to_test_plugin/page.php?action=2', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['link']);
        $this->assertEquals('Test Page 2 Admin', $aPlugin['install']['navigation'][OA_ACCOUNT_ADMIN][2]['value']);

        $this->assertEquals(2, count($aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER]));

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][0]));
        $this->assertEquals('main-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][0]['insertafter']);
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][0]['index']);
        $this->assertEquals('path_to_test_plugin/index.php', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][0]['link']);
        $this->assertEquals('Test Menu Index Manager', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][0]['value']);

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][1]));
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][1]['addto']);
        $this->assertEquals('test-menu-1', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][1]['index']);
        $this->assertEquals('path_to_test_plugin/page.php?action=1', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][1]['link']);
        $this->assertEquals('Test Page 1 Manager', $aPlugin['install']['navigation'][OA_ACCOUNT_MANAGER][1]['value']);

        $this->assertEquals(1, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADVERTISER]));

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_ADVERTISER][0]));
        $this->assertEquals('main-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADVERTISER][0]['insertafter']);
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_ADVERTISER][0]['index']);
        $this->assertEquals('path_to_test_plugin/index.php', $aPlugin['install']['navigation'][OA_ACCOUNT_ADVERTISER][0]['link']);
        $this->assertEquals('Test Menu Advertiser', $aPlugin['install']['navigation'][OA_ACCOUNT_ADVERTISER][0]['value']);


        $this->assertEquals(1, count($aPlugin['install']['navigation'][OA_ACCOUNT_TRAFFICKER]));

        $this->assertEquals(4, count($aPlugin['install']['navigation'][OA_ACCOUNT_TRAFFICKER][0]));
        $this->assertEquals('main-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_TRAFFICKER][0]['insertafter']);
        $this->assertEquals('test-menu', $aPlugin['install']['navigation'][OA_ACCOUNT_TRAFFICKER][0]['index']);
        $this->assertEquals('path_to_test_plugin/index.php', $aPlugin['install']['navigation'][OA_ACCOUNT_TRAFFICKER][0]['link']);
        $this->assertEquals('Test Menu Trafficker', $aPlugin['install']['navigation'][OA_ACCOUNT_TRAFFICKER][0]['value']);

        $this->assertEquals(3, count($aPlugin['install']['conf']['settings']));

        $this->assertEquals('setting1', $aPlugin['install']['conf']['settings'][0]['key']);
        $this->assertEquals('setval1', $aPlugin['install']['conf']['settings'][0]['value']);
        $this->assertEquals('boolean', $aPlugin['install']['conf']['settings'][0]['type']);
        $this->assertEquals('Setting 1', $aPlugin['install']['conf']['settings'][0]['label']);
        $this->assertEquals('1', $aPlugin['install']['conf']['settings'][0]['size']);
        $this->assertEquals('1', $aPlugin['install']['conf']['settings'][0]['required']);
        $this->assertEquals('1', $aPlugin['install']['conf']['settings'][0]['visible']);

        $this->assertEquals('setting2', $aPlugin['install']['conf']['settings'][1]['key']);
        $this->assertEquals('setval2', $aPlugin['install']['conf']['settings'][1]['value']);
        $this->assertEquals('integer', $aPlugin['install']['conf']['settings'][1]['type']);
        $this->assertEquals('Setting 2', $aPlugin['install']['conf']['settings'][1]['label']);
        $this->assertEquals('2', $aPlugin['install']['conf']['settings'][1]['size']);
        $this->assertEquals('1', $aPlugin['install']['conf']['settings'][1]['required']);
        $this->assertEquals('1', $aPlugin['install']['conf']['settings'][1]['visible']);

        $this->assertEquals('setting3', $aPlugin['install']['conf']['settings'][2]['key']);
        $this->assertEquals('setval3', $aPlugin['install']['conf']['settings'][2]['value']);
        $this->assertEquals('text', $aPlugin['install']['conf']['settings'][2]['type']);
        $this->assertEquals('Setting 3', $aPlugin['install']['conf']['settings'][2]['label']);
        $this->assertEquals('3', $aPlugin['install']['conf']['settings'][2]['size']);
        $this->assertEquals('0', $aPlugin['install']['conf']['settings'][2]['required']);
        $this->assertEquals('1', $aPlugin['install']['conf']['settings'][2]['visible']);

        $this->assertEquals(2, count($aPlugin['install']['conf']['preferences']));

        $this->assertEquals('preference1', $aPlugin['install']['conf']['preferences'][0]['name']);
        $this->assertEquals('prefval1', $aPlugin['install']['conf']['preferences'][0]['value']);
        $this->assertEquals('date', $aPlugin['install']['conf']['preferences'][0]['type']);
        $this->assertEquals('Pref 1', $aPlugin['install']['conf']['preferences'][0]['label']);
        $this->assertEquals('10', $aPlugin['install']['conf']['preferences'][0]['size']);
        $this->assertEquals('1', $aPlugin['install']['conf']['preferences'][0]['required']);
        $this->assertEquals('1', $aPlugin['install']['conf']['preferences'][0]['visible']);
        $this->assertEquals('MANAGER', $aPlugin['install']['conf']['preferences'][0]['permission']);

        $this->assertEquals('preference2', $aPlugin['install']['conf']['preferences'][1]['name']);
        $this->assertEquals('prefval2', $aPlugin['install']['conf']['preferences'][1]['value']);
        $this->assertEquals('text', $aPlugin['install']['conf']['preferences'][1]['type']);
        $this->assertEquals('Pref 2', $aPlugin['install']['conf']['preferences'][1]['label']);
        $this->assertEquals('12', $aPlugin['install']['conf']['preferences'][1]['size']);
        $this->assertEquals('0', $aPlugin['install']['conf']['preferences'][1]['required']);
        $this->assertEquals('0', $aPlugin['install']['conf']['preferences'][1]['visible']);
        $this->assertEquals('ADMIN', $aPlugin['install']['conf']['preferences'][1]['permission']);

        $this->assertEquals(4, count($aPlugin['install']['schema']));
        $this->assertEquals('tables_test', $aPlugin['install']['schema']['mdb2schema']);
        $this->assertEquals('db_schema', $aPlugin['install']['schema']['dboschema']);
        $this->assertEquals('db_schema.links', $aPlugin['install']['schema']['dbolinks']);
        $this->assertEquals(1, count($aPlugin['install']['schema']['dataobjects']));
        $this->assertEquals('Testplugin_table.php', $aPlugin['install']['schema']['dataobjects'][0]);

        $this->assertEquals(2, count($aPlugin['install']['components']));
        $this->assertTrue(isset($aPlugin['install']['components']['testComponent']));
        $this->assertEquals('testComponent', $aPlugin['install']['components']['testComponent']['name']);
        $this->assertTrue(isset($aPlugin['install']['components']['testComponent']['translations']));
        $this->assertEquals('{MODULEPATH}/pathToTest/_lang/', $aPlugin['install']['components']['testComponent']['translations']);

        $this->assertTrue(isset($aPlugin['install']['components']['testComponent2']));
        $this->assertEquals('testComponent2', $aPlugin['install']['components']['testComponent2']['name']);
        $this->assertTrue(isset($aPlugin['install']['components']['testComponent2']['translations']));
        $this->assertEquals('{MODULEPATH}/pathToTest2/_lang/', $aPlugin['install']['components']['testComponent2']['translations']);

        $this->assertEquals(2, count($aPlugin['install']['components']['testComponent']['hooks']));
        $this->assertEquals('testPreHook', $aPlugin['install']['components']['testComponent']['hooks'][0]);
        $this->assertEquals('testPostHook', $aPlugin['install']['components']['testComponent']['hooks'][1]);

        $this->assertEquals('prescript_install_testParse.php', $aPlugin['install']['prescript']);
        $this->assertEquals('postscript_install_testParse.php', $aPlugin['install']['postscript']);

        $this->assertEquals('prescript_uninstall_testParse.php', $aPlugin['uninstall']['prescript']);
        $this->assertEquals('postscript_uninstall_testParse.php', $aPlugin['uninstall']['postscript']);

        $this->assertEquals(12, count($aPlugin['allfiles']));
        $this->assertEquals('testParse.xml', $aPlugin['allfiles'][0]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/', $aPlugin['allfiles'][0]['path']);
        $this->assertEquals('testFile1.html', $aPlugin['allfiles'][1]['name']);
        $this->assertEquals(OX_PLUGIN_ADMINPATH . '/templates/', $aPlugin['allfiles'][1]['path']);
        $this->assertEquals('testFile2.jpg', $aPlugin['allfiles'][2]['name']);
        $this->assertEquals(OX_PLUGIN_ADMINPATH . '/images/', $aPlugin['allfiles'][2]['path']);
        $this->assertEquals('testFile3.php', $aPlugin['allfiles'][3]['name']);
        $this->assertEquals(OX_PLUGIN_ADMINPATH . '/', $aPlugin['allfiles'][3]['path']);
        $this->assertEquals('tables_test.xml', $aPlugin['allfiles'][4]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][4]['path']);
        $this->assertEquals('db_schema.ini', $aPlugin['allfiles'][5]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/DataObjects/', $aPlugin['allfiles'][5]['path']);
        $this->assertEquals('db_schema.links.ini', $aPlugin['allfiles'][6]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/DataObjects/', $aPlugin['allfiles'][6]['path']);
        $this->assertEquals('Testplugin_table.php', $aPlugin['allfiles'][7]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/DataObjects/', $aPlugin['allfiles'][7]['path']);
        $this->assertEquals('prescript_install_testParse.php', $aPlugin['allfiles'][8]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][8]['path']);
        $this->assertEquals('postscript_install_testParse.php', $aPlugin['allfiles'][9]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][9]['path']);
        $this->assertEquals('prescript_uninstall_testParse.php', $aPlugin['allfiles'][10]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][10]['path']);
        $this->assertEquals('postscript_uninstall_testParse.php', $aPlugin['allfiles'][11]['name']);
        $this->assertEquals(OX_PLUGIN_GROUPPATH . '/etc/', $aPlugin['allfiles'][11]['path']);
    }

    private function assertStructure(array $aPlugin): void
    {
        $this->assertTrue(array_key_exists('install', $aPlugin), 'array key not found [version]');

        $this->assertTrue(array_key_exists('navigation', $aPlugin['install']), 'array key not found [install][navigation]');
        $this->assertTrue(array_key_exists(OA_ACCOUNT_ADMIN, $aPlugin['install']['navigation']), 'array key not found [install][navigation][ADMIN]');
        $this->assertTrue(array_key_exists(OA_ACCOUNT_MANAGER, $aPlugin['install']['navigation']), 'array key not found [install][navigation][MANAGER]');
        $this->assertTrue(array_key_exists(OA_ACCOUNT_ADVERTISER, $aPlugin['install']['navigation']), 'array key not found [install][navigation][ADVERTISER]');
        $this->assertTrue(array_key_exists(OA_ACCOUNT_TRAFFICKER, $aPlugin['install']['navigation']), 'array key not found [install][navigation][TRAFFICKER]');
        $this->assertTrue(array_key_exists('schema', $aPlugin['install']), 'array key not found [install][schema]');
        $this->assertTrue(array_key_exists('conf', $aPlugin['install']), 'array key not found [install][conf]');
        $this->assertTrue(array_key_exists('option', $aPlugin['install']['conf']), 'array key not found [install][conf][option]');
        $this->assertTrue(array_key_exists('settings', $aPlugin['install']['conf']), 'array key not found [install][conf][settings]');
        $this->assertTrue(array_key_exists('preferences', $aPlugin['install']['conf']), 'array key not found [install][conf][preferences]');
        $this->assertTrue(array_key_exists('mdb2schema', $aPlugin['install']['schema']), 'array key not found [install][schema][mdb2schema]');
        $this->assertTrue(array_key_exists('dboschema', $aPlugin['install']['schema']), 'array key not found [install][schema][dboschema]');
        $this->assertTrue(array_key_exists('dbolinks', $aPlugin['install']['schema']), 'array key not found [install][schema][dbolinks]');
        $this->assertTrue(array_key_exists('dataobjects', $aPlugin['install']['schema']), 'array key not found [install][schema][dataobjects]');
        $this->assertIsArray($aPlugin['install']['schema']['dataobjects'], 'array key is not an array [install][schema][dataobjects]');
        $this->assertTrue(array_key_exists('components', $aPlugin['install']), 'array key not found [install][components]');
    }
}
