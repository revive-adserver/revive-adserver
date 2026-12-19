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

namespace RV\Tests\Unit\Max\Plugin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use MAX_Plugin_Translation;
use MAX_Plugin;

require_once(MAX_PATH . '/lib/max/Plugin/Translation.php');
define('MAX_PLUGINTRANSLATION_TEST_DIR', MAX_PATH . '/lib/max/Plugin/tests/testdir');
#[Group('plg')]
class PluginTranslationTest extends TestCase
{
    public function testIncludePluginLanguageFile(): void
    {
        $extension = 'nonExistingModule';
        $group = 'nonExistingPackage';
        $language = 'nonExistingLanguage';

        $ret = MAX_Plugin_Translation::includePluginLanguageFile($extension, null, $language);
        $this->assertEquals(false, $ret);
        $this->assertEquals([], $GLOBALS['_MAX']['PLUGIN_TRANSLATION'][$extension]);

        $ret = MAX_Plugin_Translation::includePluginLanguageFile($extension, $group, $language);
        $this->assertEquals(false, $ret);
        $this->assertEquals([], $GLOBALS['_MAX']['PLUGIN_TRANSLATION'][$extension][$group]);

        $translate = 'Some translation string';
        $ret = MAX_Plugin_Translation::translate($translate, $extension, $group);
        // translation wasn't included so should return the same value
        $this->assertEquals($translate, $ret);

        $path = MAX_PLUGINTRANSLATION_TEST_DIR . '/_lang/';
        include $path . 'en.php';
        $enWords = $words;

        include $path . 'pl.php';
        $plWords = $words;

        $ret = MAX_Plugin_Translation::includePluginLanguageFile($extension, null, 'en', $path);
        $this->assertEquals(true, $ret);
        $this->assertEquals($GLOBALS['_MAX']['PLUGIN_TRANSLATION'][$extension], $enWords);

        $ret = MAX_Plugin_Translation::translate('translate me', $extension, $group);
        $this->assertEquals('translated text', $ret);

        // Clear the translation memory
        unset($GLOBALS['_MAX']['PLUGIN_TRANSLATION']);

        $ret = MAX_Plugin_Translation::includePluginLanguageFile($extension, null, 'pl', $path);
        $this->assertEquals(true, $ret);
        $this->assertEquals($GLOBALS['_MAX']['PLUGIN_TRANSLATION'][$extension], array_merge($enWords, $plWords));

        // Check that a translation which doesn't exist in the selected language falls through to the english
        $ret = MAX_Plugin_Translation::translate('translate me (fallback to english)', $extension, $group);
        $this->assertEquals('this is from the english pack', $ret);

        // Check that a translation key which doesn't exist in selected or english languages returns the key unchanged
        $ret = MAX_Plugin_Translation::translate('this string does not exist in the language packs', $extension, $group);
        $this->assertEquals('this string does not exist in the language packs', $ret);

        // Check that the non-existent key with the same name as group returns the key unchanged.
        $ret = MAX_Plugin_Translation::translate($group, $extension, $group);
        $this->assertEquals($group, $ret);
    }

    /**
     * something is wrong with mock objects...
     */
    public function testConfig(): void
    {
        // Something is wrong with mock objects: getConfig() is static
        $this->markTestSkipped('Disabled since the SimpleTest suite');
        $module = 'moduleName';
        $package = 'packageName';
        $processSections = false;

        $mockPlugin = $this->createMock(MAX_Plugin::class);
        $mockPlugin->expects($this->once())->method('getConfigByFileName')->willReturn(true);

        $ret = $mockPlugin->getConfig($module, $package, null, $commonPackageConfig = true, $processSections);
        $this->assertEquals(true, $ret);
    }

    public function testGetPlugins(): void
    {
        // It mocked instance methods, but getPlugins() and the methods it calls are static
        $this->markTestSkipped('Disabled since the SimpleTest suite');
    }
}
