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

namespace RV\Tests\Unit\OA\Admin;

use PHPUnit\Framework\Attributes\Group;
use RV\Tests\TestCase;
use ReflectionClass;
use OA_Admin_UI;
use ReflectionMethod;

require_once MAX_PATH . '/lib/OA/Admin/UI.php';
#[Group('admin')]
class UITest extends TestCase
{
    private array $savedPreferences;
    private array $savedConfig;

    protected function setUp(): void
    {
        $this->savedPreferences = $GLOBALS['_MAX']['PREF'] ?? [];
        $this->savedConfig = $GLOBALS['_MAX']['CONF'];
    }

    protected function tearDown(): void
    {
        $GLOBALS['_MAX']['PREF'] = $this->savedPreferences;
        $GLOBALS['_MAX']['CONF'] = $this->savedConfig;
    }

    public function testCalendarLanguageFallsBackToConfiguration(): void
    {
        $GLOBALS['_MAX']['PREF'] = [];
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'es';

        $this->assertEquals(
            ['assets/js/jscalendar/lang/calendar-es.js'],
            $this->getCalendarTranslationFiles(),
        );

        $GLOBALS['_MAX']['PREF']['language'] = '';
        $this->assertEquals(
            ['assets/js/jscalendar/lang/calendar-es.js'],
            $this->getCalendarTranslationFiles(),
        );
    }

    public function testCalendarLanguagePrefersUserPreference(): void
    {
        $GLOBALS['_MAX']['PREF']['language'] = 'it';
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'es';

        $this->assertEquals(
            ['assets/js/jscalendar/lang/calendar-it.js'],
            $this->getCalendarTranslationFiles(),
        );
    }

    public function testCalendarLanguageMapsLegacyConfiguration(): void
    {
        $GLOBALS['_MAX']['PREF'] = [];
        $GLOBALS['_MAX']['CONF']['max']['language'] = 'polish';

        $this->assertEquals(
            ['assets/js/jscalendar/lang/calendar-pl.js'],
            $this->getCalendarTranslationFiles(),
        );

        // Preferences can inherit the legacy value from the configuration.
        $GLOBALS['_MAX']['PREF']['language'] = 'polish';
        $this->assertEquals(
            ['assets/js/jscalendar/lang/calendar-pl.js'],
            $this->getCalendarTranslationFiles(),
        );
    }

    private function getCalendarTranslationFiles(): array
    {
        $ui = (new ReflectionClass(OA_Admin_UI::class))->newInstanceWithoutConstructor();
        (new ReflectionMethod(OA_Admin_UI::class, 'addJsCalendarTranslation'))->invoke($ui);

        return $ui->otherJSFiles;
    }
}
