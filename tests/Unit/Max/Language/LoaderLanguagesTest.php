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

namespace RV\Tests\Unit\Max\Language;

use Language_Loader;
use PHPUnit\Framework\Attributes\Group;
use ReflectionProperty;
use RV\Tests\TestCase;

require_once(MAX_PATH . '/lib/max/language/Loader.php');
#[Group('util')]
class LoaderLanguagesTest extends TestCase
{
    private array $aGlobals;

    private array $aLastLoaded;

    protected function setUp(): void
    {
        // The tests load other languages: the strings, the loader's cache
        // and the settings are restored for the tests that follow
        $this->aGlobals = [
            'strings' => array_filter($GLOBALS, fn ($key): bool => str_starts_with($key, 'str'), ARRAY_FILTER_USE_KEY),
            'PREF' => $GLOBALS['_MAX']['PREF'] ?? null,
            'CONF' => $GLOBALS['_MAX']['CONF'],
        ];
        $this->aLastLoaded = $this->lastLoaded()->getValue();

        // Start with nothing loaded
        $this->lastLoaded()->setValue(null, []);
    }

    protected function tearDown(): void
    {
        foreach (array_keys($GLOBALS) as $key) {
            if (str_starts_with($key, 'str')) {
                unset($GLOBALS[$key]);
            }
        }
        foreach ($this->aGlobals['strings'] as $key => $value) {
            $GLOBALS[$key] = $value;
        }
        if ($this->aGlobals['PREF'] === null) {
            unset($GLOBALS['_MAX']['PREF']);
        } else {
            $GLOBALS['_MAX']['PREF'] = $this->aGlobals['PREF'];
        }
        $GLOBALS['_MAX']['CONF'] = $this->aGlobals['CONF'];
        $this->lastLoaded()->setValue(null, $this->aLastLoaded);
    }

    private function lastLoaded(): ReflectionProperty
    {
        return new ReflectionProperty(Language_Loader::class, 'aLastLoaded');
    }

    public function testResolveLanguage(): void
    {
        $savedPreferences = $GLOBALS['_MAX']['PREF'] ?? [];
        $savedConfig = $GLOBALS['_MAX']['CONF'];

        try {
            $GLOBALS['_MAX']['PREF'] = [];
            $GLOBALS['_MAX']['CONF']['max']['language'] = 'polish';
            $this->assertEquals('pl', Language_Loader::resolveLanguage());

            $GLOBALS['_MAX']['PREF']['language'] = 'de';
            $this->assertEquals('de', Language_Loader::resolveLanguage());
            $this->assertEquals('fr', Language_Loader::resolveLanguage('fr'));

            $GLOBALS['_MAX']['PREF']['language'] = 'invalid';
            $this->assertEquals('pl', Language_Loader::resolveLanguage());
        } finally {
            $GLOBALS['_MAX']['PREF'] = $savedPreferences;
            $GLOBALS['_MAX']['CONF'] = $savedConfig;
        }
    }

    public function testLoad(): void
    {
        $PRODUCT_NAME = $PRODUCT_DOCSURL = 'FOO';

        //prepare expected value
        include MAX_PATH . '/lib/max/language/en/default.lang.php';
        $aExpected['en']['default']['strHome'] = $GLOBALS['strHome'];
        include MAX_PATH . '/lib/max/language/pl/default.lang.php';
        $aExpected['pl']['default']['strHome'] = $GLOBALS['strHome'];
        include MAX_PATH . '/lib/max/language/ru/default.lang.php';
        $aExpected['ru']['default']['strHome'] = $GLOBALS['strHome'];

        include MAX_PATH . '/lib/max/language/ko/settings.lang.php';
        $aExpected['ko']['settings']['strInstall'] = $GLOBALS['strInstall'];
        include MAX_PATH . '/lib/max/language/en/settings.lang.php';
        $aExpected['en']['settings']['strInstall'] = $GLOBALS['strInstall'];
        include MAX_PATH . '/lib/max/language/de/settings.lang.php';
        $aExpected['de']['settings']['strInstall'] = $GLOBALS['strInstall'];
        include MAX_PATH . '/lib/max/language/pl/settings.lang.php';
        $aExpected['pl']['settings']['strInstall'] = $GLOBALS['strInstall'];

        unset($GLOBALS['strHome']);
        unset($GLOBALS['strInstall']);

        // Try to load file that not exist
        Language_Loader::load('notexist');
        $this->assertFalse(isset($GLOBALS['strHome']));

        // Test default load when empty $GLOBALS['_MAX']['CONF'] and  $GLOBALS['_MAX']['PREF']
        Language_Loader::load();
        $this->assertEquals($aExpected['en']['default']['strHome'], $GLOBALS['strHome']);

        // Test load language file by user pref settings
        $GLOBALS['_MAX']['PREF']['language'] = 'pl';
        Language_Loader::load();
        $this->assertEquals($aExpected['pl']['default']['strHome'], $GLOBALS['strHome']);

        // Test load language file by parameter (overwriting user pref settings)
        Language_Loader::load('default', 'ru');
        $this->assertEquals($aExpected['ru']['default']['strHome'], $GLOBALS['strHome']);

        // Test load 'en' again (detect problems with switching languages back)
        Language_Loader::load('default', 'en');
        $this->assertEquals($aExpected['en']['default']['strHome'], $GLOBALS['strHome']);

        // Test load language file by config settings when user language file not exist
        unset($GLOBALS['strHome']);
        unset($GLOBALS['strInstall']);
        $GLOBALS['_MAX']['PREF']['language'] = 'xyz';
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'ko';
        Language_Loader::load('settings');
        $this->assertEquals($aExpected['ko']['settings']['strInstall'], $GLOBALS['strInstall']);

        // Test that language is loaded based on user preferences
        unset($GLOBALS['strInstall']);
        $GLOBALS['_MAX']['PREF']['language'] = 'de';
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'polish';
        Language_Loader::load('settings');
        $this->assertEquals($aExpected['de']['settings']['strInstall'], $GLOBALS['strInstall']);

        // Test that language is loaded based on config file and laguage name is long (like in 2.4)
        unset($GLOBALS['strInstall']);
        unset($GLOBALS['_MAX']['PREF']['language']);
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'polish';
        Language_Loader::load('settings');
        $this->assertEquals($aExpected['pl']['settings']['strInstall'], $GLOBALS['strInstall']);

        // Test load language by PREF setting, CONF should be ignored
        $GLOBALS['_MAX']['PREF']['language'] = 'de';
        Language_Loader::load('settings');
        $this->assertEquals($aExpected['de']['settings']['strInstall'], $GLOBALS['strInstall']);
        // Test load language by parameter, PREF and CONF setting should be ignored
        Language_Loader::load('settings', 'en');
        $this->assertEquals($aExpected['en']['settings']['strInstall'], $GLOBALS['strInstall']);
    }
}
